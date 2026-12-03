<?php
declare(strict_types=1);

/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com
 * License: MIT License
 */

$housequery = 1;
global $db, $ir, $userid, $h, $set, $lv, $cm, $fm;
require_once('globals.php');

// Ensure safe defaults for variables coming from globals.php
$userid = (int) ($userid ?? 0);
$lv     = (string) ($lv ?? 'Never');
$cm     = (string) ($cm ?? '0');
$fm     = (string) ($fm ?? '0');

if (
    isset($_SERVER['DOCUMENT_ROOT'])
    && file_exists($_SERVER['DOCUMENT_ROOT'] . '/installer.php')
    && function_exists('check_access')
    && check_access('administrator')
) {
    echo '
    <span style="font-weight: bold; font-size: 42px; color: red;">
        WARNING: you have not deleted installer.php from the server.
        <br />
        We suggest you do this immediately.
    </span>
    ';
}

/** Let's add the attack image and the guild placement here */
$guild = (string) ($ir['guild'] ?? '');

if ($guild === '') {
    $random    = random_int(1, 4);
    $famKey    = 'fam' . $random;
    $assigned  = (string) ($set[$famKey] ?? '');
    $famChoice = htmlspecialchars((string) ($set['famchoice'] ?? ''), ENT_QUOTES, 'UTF-8');
    $safeTeam  = htmlspecialchars($assigned, ENT_QUOTES, 'UTF-8');

    if ($assigned !== '') {
        $escapedTeam = $db->escape($assigned);
        $db->query(
            "UPDATE `users`
             SET `guild` = '{$escapedTeam}'
             WHERE `userid` = {$userid}"
        );

        echo "
        <center>
            <fieldset class='field_set'>
                <legend class='legend'><center>Your <font color='blue'>{$famChoice}</font> Team</center></legend>
                <h1><br>You were placed into <font color='blue'>{$safeTeam}</font>. Your goal is to gain as many points each month for the {$famChoice} cup.</h1><br>
            </fieldset>
        </center>";
    }

    /* Let's create the folder for the user's images */
    $userFolderId = (int) ($ir['userid'] ?? $userid);
    $dirPath      = 'images/display_pic/' . $userFolderId;

    if (!is_dir($dirPath)) {
        if (!mkdir($dirPath, 0755, true) && !is_dir($dirPath)) {
            echo 'Error: Failed to create directory.';
        }
    }
    /* End of file creations */
}
/** Let's end the attack image and the guild placement here */

$username = htmlspecialchars((string) ($ir['username'] ?? 'Player'), ENT_QUOTES, 'UTF-8');

echo '
<b>Welcome, ' . $username . '!</b>
<br />
<em>Your last visit was: ' . htmlspecialchars($lv, ENT_QUOTES, 'UTF-8') . '.</em>
';

$expCurrent = (float) ($ir['exp'] ?? 0);
$expNeeded  = (float) ($ir['exp_needed'] ?? 0);
$exp        = $expNeeded > 0 ? (int) (($expCurrent / $expNeeded) * 100) : 0;

// Helper to format hospital/jail duration cleanly
$formatDuration = static function (int $totalMinutes): string {
    if ($totalMinutes < 60) {
        $minLabel = ($totalMinutes === 1) ? 'Minute' : 'Minutes';
        return "{$totalMinutes} {$minLabel}";
    }

    $hours     = intdiv($totalMinutes, 60);
    $mins      = $totalMinutes % 60;
    $hourLabel = ($hours === 1) ? 'Hour' : 'Hours';
    $output    = "{$hours} {$hourLabel}";

    if ($mins > 0) {
        $minLabel = ($mins === 1) ? 'Minute' : 'Minutes';
        $output  .= " {$mins} {$minLabel}";
    }

    return $output;
};

$geninf       = '';
$hospitalMins = (int) ($ir['hospital'] ?? 0);
$jailMins     = (int) ($ir['jail'] ?? 0);

if ($hospitalMins > 0) {
    $duration = $formatDuration($hospitalMins);
    $geninf  .= "<tr><td colspan='2'><font color='red'><center>{$username} you are in hospital for another {$duration}</center></font></td></tr>";
}

if ($jailMins > 0) {
    $duration = $formatDuration($jailMins);
    $geninf  .= "<tr><td colspan='2'><font color='red'><center>{$username} you are in Jail for another {$duration}</center></font></td></tr>";
}

$crystalsLabel = htmlspecialchars((string) ($set['crystals'] ?? 'Crystals'), ENT_QUOTES, 'UTF-8');
$moneyLabel    = htmlspecialchars((string) ($set['money'] ?? 'Money'), ENT_QUOTES, 'UTF-8');
$currSymb      = (string) ($set['currsymb'] ?? '$'); // stored as an HTML entity (e.g. &#163;), printed as-is like header.php does
$level         = (int) ($ir['level'] ?? 1);
$hp            = number_format((float) ($ir['hp'] ?? 0));
$maxHp         = number_format((float) ($ir['maxhp'] ?? 0));
$houseName     = htmlspecialchars((string) ($ir['hNAME'] ?? 'None'), ENT_QUOTES, 'UTF-8');
$daysOld       = number_format((int) ($ir['daysold'] ?? 0));

echo "
<table cellspacing='1' cellpadding='3' class='table' width='70%'>
    <tr>
        <td colspan='2' class='h'><center><b>General Information</b></center></td>
    </tr>
    {$geninf}
    <tr>
        <td><b>Name:</b> {$username}</td>
        <td><b>{$crystalsLabel}:</b> {$cm}</td>
    </tr>
    <tr>
        <td><b>Level:</b> {$level}</td>
        <td><b>Exp:</b> {$exp}%</td>
    </tr>
    <tr>
        <td><b>{$moneyLabel}:</b> {$currSymb}{$fm}</td>
        <td><b>HP:</b> {$hp}/{$maxHp}</td>
    </tr>
    <tr>
        <td><b>Property:</b> {$houseName}</td>
        <td><b>Days Old:</b> {$daysOld}</td>
    </tr>
";

$strength = (float) ($ir['strength'] ?? 0);
$agility  = (float) ($ir['agility'] ?? 0);
$guard    = (float) ($ir['guard'] ?? 0);
$labour   = (float) ($ir['labour'] ?? 0);
$iq       = (float) ($ir['IQ'] ?? 0);
$ts       = $strength + $agility + $guard + $labour + $iq;

$ir['strank']  = get_rank($strength, 'strength');
$ir['agirank'] = get_rank($agility, 'agility');
$ir['guarank'] = get_rank($guard, 'guard');
$ir['labrank'] = get_rank($labour, 'labour');
$ir['IQrank']  = get_rank($iq, 'IQ');
$tsrank        = get_rank($ts, 'strength+agility+guard+labour+IQ');

$fmtStrength = number_format($strength);
$fmtAgility  = number_format($agility);
$fmtGuard    = number_format($guard);
$fmtLabour   = number_format($labour);
$fmtIq       = number_format($iq);
$fmtTs       = number_format($ts);

echo "
    <tr>
        <td class='h' colspan='2'><b>Stats Info</b></td>
    </tr>
    <tr>
        <td><b>Strength:</b> {$fmtStrength} [Ranked: {$ir['strank']}]</td>
        <td><b>Agility:</b> {$fmtAgility} [Ranked: {$ir['agirank']}]</td>
    </tr>
    <tr>
        <td><b>Guard:</b> {$fmtGuard} [Ranked: {$ir['guarank']}]</td>
        <td><b>Labour:</b> {$fmtLabour} [Ranked: {$ir['labrank']}]</td>
    </tr>
    <tr>
        <td><b>IQ:</b> {$fmtIq} [Ranked: {$ir['IQrank']}]</td>
        <td><b>Total stats:</b> {$fmtTs} [Ranked: {$tsrank}]</td>
    </tr>
</table>
";

$q    = $db->query('SELECT `content` FROM `papercontent`');
$news = (string) ($db->fetch_single($q) ?? '');
$db->free_result($q);

$gameName = htmlspecialchars((string) ($set['game_name'] ?? 'Game'), ENT_QUOTES, 'UTF-8');

echo $gameName . ' Latest News:
<br />
' . nl2br(htmlspecialchars($news, ENT_QUOTES, 'UTF-8')) . '
<br />
';

$h->endpage();
