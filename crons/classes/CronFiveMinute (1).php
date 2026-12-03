<?php

declare(strict_types=1);

if (!defined('CRON_FILE_INC') || CRON_FILE_INC !== true) {
    exit;
}

final class CronFiveMinute extends CronHandler
{
    private static ?self $instance = null;

    /**
     * @param database|null $db
     * @return self
     */
    public static function getInstance(?database $db = null): self
    {
        parent::getInstance($db);
        self::$instance ??= new self($db);

        return self::$instance;
    }

    public function getClassName(): string
    {
        return self::class;
    }

    /**
     * @param int $increments
     * @return void
     * @throws Throwable
     */
    public function doFullRun(int $increments): void
    {
        if ($increments > 0 && empty($this->pendingIncrements)) {
            $this->pendingIncrements = $increments;
        }

        parent::doFullRunActual([
            'updateUserStatBars',
        ], $this);
    }

    /**
     * @return void
     */
    public function updateUserStatBars(): void
    {
        $increments = (int) ($this->pendingIncrements ?? 0);

        $this->db->query(
            "UPDATE users SET
            brave = LEAST(brave + (((maxbrave / 10) + 0.5) * {$increments}), maxbrave),
            hp = LEAST(hp + ((maxhp / 3) * {$increments}), maxhp),
            will = LEAST(will + (10 * {$increments}), maxwill),
            energy = IF(donatordays > 0,
                LEAST(energy + ((maxenergy / 6) * {$increments}), maxenergy),
                LEAST(energy + ((maxenergy / 12.5) * {$increments}), maxenergy)
            ),
            verified = 0"
        );

        $this->updateAffectedRowCnt();
    }
}
