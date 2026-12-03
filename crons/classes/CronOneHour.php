<?php
declare(strict_types=1);

if (!defined('CRON_FILE_INC')) {
    exit;
}

final class CronOneHour extends CronHandler
{
    private static ?self $instance = null;

    /**
     * @param database|null $db
     * @return self
     */
    public static function getInstance(?database $db = null): self
    {
        parent::getInstance($db);
        if (self::$instance === null) {
            self::$instance = new self($db);
        }
        return self::$instance;
    }

    /**
     * @param int $increments
     * @return void
     * @throws Throwable
     */
    public function doFullRun(int $increments): void
    {
        if (!empty($increments) && empty($this->pendingIncrements)) {
            $this->pendingIncrements = $increments;
        }
        parent::doFullRunActual([
            'processGangCrimes',
            'resetVerifiedStatus',
        ], $this);
    }

    /**
     * @return void
     */
    public function processGangCrimes(): void
    {
        $increments = (int)($this->pendingIncrements ?? 0);

        $this->db->query(
            'UPDATE gangs SET gangCHOURS = GREATEST(gangCHOURS - ' . $increments . ', 0) WHERE gangCRIME > 0'
        );
        $this->updateAffectedRowCnt();

        $q = $this->db->query(
            'SELECT gangID, ocSTARTTEXT, ocSUCCTEXT, ocFAILTEXT, ocMINMONEY, ocMAXMONEY, ocID, ocNAME
            FROM gangs AS g
            INNER JOIN orgcrimes AS oc ON g.gangCRIME = oc.ocID
            WHERE g.gangCRIME > 0 AND g.gangCHOURS <= 0'
        );

        while ($r = $this->db->fetch_row($q)) {
            $gangId   = (int)$r['gangID'];
            $ocId     = (int)$r['ocID'];
            $minMoney = (int)$r['ocMINMONEY'];
            $maxMoney = (int)$r['ocMAXMONEY'];
            $ocName   = $this->db->escape((string)$r['ocNAME']);

            // random_int() is preferred in PHP 7/8; ensure min <= max to prevent ValueError
            $suc = random_int(0, 1) === 1;

            if ($suc) {
                $rawLog = (string)$r['ocSTARTTEXT'] . (string)$r['ocSUCCTEXT'];
                $muny   = ($minMoney <= $maxMoney) ? random_int($minMoney, $maxMoney) : $minMoney;
                $result = 'success';
                $msg    = 'Your Gang\'s Organised Crime Succeeded.';

                $this->db->query(
                    'UPDATE gangs SET gangMONEY = gangMONEY + ' . $muny . ', gangCRIME = 0 WHERE gangID = ' . $gangId
                );
                $this->updateAffectedRowCnt();
            } else {
                $rawLog = (string)$r['ocSTARTTEXT'] . (string)$r['ocFAILTEXT'];
                $muny   = 0;
                $result = 'failure';
                $msg    = 'Your Gang\'s Organised Crime Failed.';

                $this->db->query(
                    'UPDATE gangs SET gangCRIME = 0 WHERE gangID = ' . $gangId
                );
                $this->updateAffectedRowCnt();
            }

            $log = $this->db->escape(str_replace('{muny}', (string)$muny, $rawLog));

            $this->db->query(sprintf(
                "INSERT INTO oclogs (oclOC, oclGANG, oclLOG, oclRESULT, oclMONEY, ocCRIMEN, ocTIME)
                VALUES (%u, %u, '%s', '%s', %u, '%s', %u)",
                $ocId,
                $gangId,
                $log,
                $result,
                $muny,
                $ocName,
                time()
            ));
            $i = (int)$this->db->insert_id();
            $this->updateAffectedRowCnt();

            $qm = $this->db->query(
                'SELECT userid FROM users WHERE gang = ' . $gangId
            );
            while ($rm = $this->db->fetch_row($qm)) {
                event_add(
                    (int)$rm['userid'],
                    $msg . ' Go <a href="oclog.php?ID=' . $i . '">here</a> to view the details.'
                );
                $this->updateAffectedRowCnt();
            }
            $this->db->free_result($qm);
        }

        $this->db->free_result($q);
    }

    public function resetVerifiedStatus(): void
    {
        $this->db->query(
            'UPDATE users SET verified = 0 WHERE verified > 0'
        );
        $this->updateAffectedRowCnt();
    }

    public function getClassName(): string
    {
        return __CLASS__;
    }
}
