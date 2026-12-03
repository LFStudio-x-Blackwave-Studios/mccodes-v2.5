<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/**
 * Return the difference between the current time and a given time, formatted in appropriate units so the number is not too big or small.
 * @param string|int $time_stamp The timestamp to find the difference to.
 * @return string The difference formatted in units so that the numerical component is not less than 1 or absurdly large.
 */


function datetime_parse(string|int $time_stamp): string
{
    $time_difference = ($_SERVER['REQUEST_TIME'] - (int)$time_stamp);
    $unit =
            ['second', 'minute', 'hour', 'day', 'week', 'month', 'year'];
    $lengths = [60, 60, 24, 7, 4.35, 12];
    for ($i = 0; $time_difference >= $lengths[$i]; $i++)
    {
        $time_difference = $time_difference / $lengths[$i];
    }
    $time_difference = round($time_difference);
    return $time_difference . ' ' . $unit[$i]
            . (($time_difference > 1 OR $time_difference < 1) ? 's'
                    : '') . ' ago';
}

/**
 * Format money in the way humans expect to read it.
 * @param int|float|string $muny The amount of money to display
 * @param string $symb The money unit symbol to use, e.g. $
 * @return string
 */
function money_formatter(int|float|string $muny): string
{
    return NULL . number_format((float)$muny);
}

/**
 * Constructs a drop-down listbox of all the item types in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the item type which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first item type alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
 /* illusions edited line 52 part 
 function itemtype_dropdown(string $ddname = 'item_type', int $selected = -1): */
 
function itemtype_dropdown(string $ddname = 'item_type', $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `itmtypeid`, `itmtypename`
    				 FROM `itemtypes`
    				 ORDER BY `itmtypename` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['itmtypeid']}'";
        if ($selected == $r['itmtypeid'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['itmtypename']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the items in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the item which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first item alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function item_dropdown(string $ddname = 'item', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `itmid`, `itmname`
    				 FROM `items`
    				 ORDER BY `itmname` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['itmid']}'";
        if ($selected == $r['itmid'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['itmname']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the items in the game to let the user select one, including a "None" option.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the item which should be selected by default.<br />
 * Not specifying this or setting it to a number less than 1 makes "None" selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function item2_dropdown(string $ddname = 'item', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `itmid`, `itmname`
    				 FROM `items`
    				 ORDER BY `itmname` ASC');
    if ($selected < 1)
    {
        $ret .= "<option value='0' selected='selected'>-- None --</option>";
    }
    else
    {
        $ret .= "<option value='0'>-- None --</option>";
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['itmid']}'";
        if ($selected == $r['itmid'])
        {
            $ret .= " selected='selected'";
        }
        $ret .= ">{$r['itmname']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the locations in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the location which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first item alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function location_dropdown(string $ddname = 'location', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `cityid`, `cityname`
    				 FROM `cities`
    				 ORDER BY `cityname` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['cityid']}'";
        if ($selected == $r['cityid'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['cityname']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the shops in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the shop which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first shop alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function shop_dropdown(string $ddname = 'shop', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `shopID`, `shopNAME`
    				 FROM `shops`
    				 ORDER BY `shopNAME` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['shopID']}'";
        if ($selected == $r['shopID'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['shopNAME']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the registered users in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the user who should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first user alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function user_dropdown(string $ddname = 'user', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `userid`, `username`
    				 FROM `users`
    				 ORDER BY `username` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['userid']}'";
        if ($selected == $r['userid'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['username']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the challenge bot NPC users in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the bot who should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first bot alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function challengebot_dropdown(string $ddname = 'bot', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `u`.`userid`, `u`.`username`
                     FROM `challengebots` AS `cb`
                     INNER JOIN `users` AS `u`
                     ON `cb`.`cb_npcid` = `u`.`userid`
                     ORDER BY `u`.`username` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['userid']}'";
        if ($selected == $r['userid'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['username']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the users in federal jail in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the user who should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first user alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function fed_user_dropdown(string $ddname = 'user', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `userid`, `username`
                     FROM `users`
                     WHERE `fedjail` = 1
                     ORDER BY `username` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['userid']}'";
        if ($selected == $r['userid'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['username']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the mail banned users in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the user who should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first user alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function mailb_user_dropdown(string $ddname = 'user', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `userid`, `username`
                     FROM `users`
                     WHERE `mailban` > 0
                     ORDER BY `username` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['userid']}'";
        if ($selected == $r['userid'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['username']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the forum banned users in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the user who should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first user alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function forumb_user_dropdown(string $ddname = 'user', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `userid`, `username`
                     FROM `users`
                     WHERE `forumban` > 0
                     ORDER BY `username` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['userid']}'";
        if ($selected == $r['userid'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['username']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the jobs in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the job which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first job alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function job_dropdown(string $ddname = 'job', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `jID`, `jNAME`
    				 FROM `jobs`
    				 ORDER BY `jNAME` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['jID']}'";
        if ($selected == $r['jID'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['jNAME']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the job ranks in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the job rank which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first job's first job rank alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function jobrank_dropdown(string $ddname = 'jobrank', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `jrID`, `jNAME`, `jrNAME`
                     FROM `jobranks` AS `jr`
                     INNER JOIN `jobs` AS `j`
                     ON `jr`.`jrJOB` = `j`.`jID`
                     ORDER BY `j`.`jNAME` ASC, `jr`.`jrNAME` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['jrID']}'";
        if ($selected == $r['jrID'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['jNAME']} - {$r['jrNAME']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the houses in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the house which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first house alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function house_dropdown(string $ddname = 'house', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `hID`, `hNAME`, `hWILL`
    				 FROM houses
    				 ORDER BY `hNAME` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['hID']}'";
        if ($selected == $r['hID'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['hNAME']} Will for this Property is > {$r['hWILL']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the houses in the game to let the user select one.<br />
 * However, the values in the list box return the house's maximum will value instead of its ID.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the house which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first house alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function house2_dropdown(string $ddname = 'house', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `hWILL`, `hNAME`
    				 FROM houses
    				 ORDER BY `hNAME` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['hWILL']}'";
        if ($selected == $r['hWILL'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['hNAME']} Will {$r['hWILL']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the courses in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the course which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first course alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function course_dropdown(string $ddname = 'course', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `crID`, `crNAME`
    				 FROM `courses`
    				 ORDER BY `crNAME` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['crID']}'";
        if ($selected == $r['crID'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['crNAME']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the crimes in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the crime which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first crime alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function crime_dropdown(string $ddname = 'crime', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `crimeID`, `crimeNAME`
    				 FROM `crimes`
    				 ORDER BY `crimeNAME` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['crimeID']}'";
        if ($selected == $r['crimeID'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['crimeNAME']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the crime groups in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the crime group which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first crime group alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function crimegroup_dropdown(string $ddname = 'crimegroup',
                             int    $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `cgID`, `cgNAME`
    				 FROM `crimegroups`
    				 ORDER BY `cgNAME` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['cgID']}'";
        if ($selected == $r['cgID'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['cgNAME']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Sends a user an event, given their ID and the text.
 * @param int $userid The user ID to be sent the event
 * @param string $text The event's text. This should be fully sanitized for HTML, but not pre-escaped for database insertion.
 * @return int 1
 */
function event_add($userid, $text, $connection = 0)
{
    global $db;
    $text = $db->escape($text);
    $db->query(
            "INSERT INTO `events`
             VALUES(NULL, $userid, " . time() . ", 0, '$text')");
    $db->query(
            "UPDATE `users`
             SET `new_events` = `new_events` + 1
             WHERE `userid` = {$userid}");
    return 1;
}

/**
 * Internal function: used to see if a user is due to level up, and if so, perform that levelup.
 */
function check_level(): void
{
    global $db, $ir, $userid;
    $ir['exp_needed'] =
            (int) (($ir['level'] + 1) * ($ir['level'] + 1)
                    * ($ir['level'] + 1) * 2.2);
    if ($ir['exp'] >= $ir['exp_needed'])
    {
        $expu = $ir['exp'] - $ir['exp_needed'];
        $ir['level'] += 1;
        $ir['exp'] = $expu;
        $ir['energy'] += 2;
        $ir['brave'] += 2;
        $ir['maxenergy'] += 2;
        $ir['maxbrave'] += 2;
        $ir['hp'] += 50;
        $ir['maxhp'] += 50;
        $ir['exp_needed'] =
                (int) (($ir['level'] + 1) * ($ir['level'] + 1)
                        * ($ir['level'] + 1) * 2.2);
        $db->query(
                "UPDATE `users`
                 SET `level` = `level` + 1, exp = {$expu},
                 `energy` = `energy` + 2, `brave` = `brave` + 2,
                 `maxenergy` = `maxenergy` + 2, `maxbrave` = `maxbrave` + 2,
                 `hp` = `hp` + 50, `maxhp` = `maxhp` + 50
                 WHERE `userid` = {$userid}");
    }
}

/**
 * Get the "rank" a user has for a particular stat - if the return is n, then the user has the nth-highest value for that stat.
 * @param int|float $stat The value of the current user's stat.
 * @param string $mykey The stat to be ranked in. Must be a valid column name in the userstats table
 * @return int The user's rank in the stat
 */
function get_rank(int|float $stat, string $mykey): int
{
    global $db, $userid;
    $q =
            $db->query(
                    "SELECT count(`u`.`userid`)
                    FROM `userstats` AS `us`
                    LEFT JOIN `users` AS `u`
                    ON `us`.`userid` = `u`.`userid`
                    WHERE {$mykey} > {$stat}
                    AND `us`.`userid` != {$userid} AND `u`.`user_level` != 0");
    $result = $db->fetch_single($q) + 1;
    $db->free_result($q);
    return $result;
}

/**
 * Give a particular user a particular quantity of some item.
 * @param int $user The user ID who is to be given the item
 * @param int $itemid The item ID which is to be given
 * @param int $qty The item quantity to be given
 * @param int $notid [optional] If specified and greater than zero, prevents the item given's<br />
 * database entry combining with inventory id $notid.
 */
function item_add(int $user, int $itemid, int $qty, int $notid = 0): void
{
    global $db;
    if ($notid > 0)
    {
        $q =
                $db->query(
                        "SELECT `inv_id`
                         FROM `inventory`
                         WHERE `inv_userid` = {$user}
                         AND `inv_itemid` = {$itemid}
                         AND `inv_id` != {$notid}
                         LIMIT 1");
    }
    else
    {
        $q =
                $db->query(
                        "SELECT `inv_id`
                         FROM `inventory`
                         WHERE `inv_userid` = {$user}
                         AND `inv_itemid` = {$itemid}
                         LIMIT 1");
    }
    if ($db->num_rows($q) > 0)
    {
        $r = $db->fetch_row($q);
        $db->query(
                "UPDATE `inventory`
                SET `inv_qty` = `inv_qty` + {$qty}
                WHERE `inv_id` = {$r['inv_id']}");
    }
    else
    {
        $db->query(
                "INSERT INTO `inventory`
                 (`inv_itemid`, `inv_userid`, `inv_qty`)
                 VALUES ({$itemid}, {$user}, {$qty})");
    }
    $db->free_result($q);
}

/**
 * Take away from a particular user a particular quantity of some item.<br />
 * If they don't have enough of that item to be taken, takes away any that they do have.
 * @param int $user The user ID who is to lose the item
 * @param int $itemid The item ID which is to be taken
 * @param int $qty The item quantity to be taken
 */
function item_remove(int $user, int $itemid, int $qty): void
{
    global $db;
    $q =
            $db->query(
                    "SELECT `inv_id`, `inv_qty`
                     FROM `inventory`
                     WHERE `inv_userid` = {$user}
                     AND `inv_itemid` = {$itemid}
                     LIMIT 1");
    if ($db->num_rows($q) > 0)
    {
        $r = $db->fetch_row($q);
        if ($r['inv_qty'] > $qty)
        {
            $db->query(
                    "UPDATE `inventory`
                     SET `inv_qty` = `inv_qty` - {$qty}
                     WHERE `inv_id` = {$r['inv_id']}");
        }
        else
        {
            $db->query(
                    "DELETE FROM `inventory`
            		 WHERE `inv_id` = {$r['inv_id']}");
        }
    }
    $db->free_result($q);
}

/**
 * Constructs a drop-down listbox of all the forums in the game to let the user select one.
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the forum which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first forum alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function forum_dropdown(string $ddname = 'forum', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                'SELECT `ff_id`, `ff_name`
    				 FROM `forum_forums`
    				 ORDER BY `ff_name` ASC');
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['ff_id']}'";
        if ($selected == $r['ff_id'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['ff_name']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Constructs a drop-down listbox of all the forums in the game, except gang forums, to let the user select one.<br />
 * @param string $ddname The "name" attribute the &lt;select&gt; attribute should have
 * @param int $selected [optional] The <i>ID number</i> of the forum which should be selected by default.<br />
 * Not specifying this or setting it to -1 makes the first forum alphabetically be selected.
 * @return string The HTML code for the listbox, to be inserted in a form.
 */
function forum2_dropdown(string $ddname = 'forum', int $selected = -1): string
{
    global $db;
    $ret = "<select name='$ddname' type='dropdown'>";
    $q =
            $db->query(
                    "SELECT `ff_id`, `ff_name`
                     FROM `forum_forums`
                     WHERE `ff_auth` != 'gang'
                     ORDER BY `ff_name` ASC");
    if ($selected == -1)
    {
        $first = 0;
    }
    else
    {
        $first = 1;
    }
    while ($r = $db->fetch_row($q))
    {
        $ret .= "\n<option value='{$r['ff_id']}'";
        if ($selected == $r['ff_id'] || $first == 0)
        {
            $ret .= " selected='selected'";
            $first = 1;
        }
        $ret .= ">{$r['ff_name']}</option>";
    }
    $db->free_result($q);
    $ret .= "\n</select>";
    return $ret;
}

/**
 * Records an action by a member of staff in the central staff log.
 * @param string $text The log's text. This should be fully sanitized for HTML, but not pre-escaped for database insertion.
 */
function stafflog_add(string $text): void
{
    global $db, $ir;
    $IP = $db->escape($_SERVER['REMOTE_ADDR']);
    $text = $db->escape($text);
    $db->query(
            "INSERT INTO `stafflog`
             VALUES(NULL, {$ir['userid']}, " . time() . ", '$text', '$IP')");
}

function imagelog_add(string $text): void
{
    global $db, $ir;
    $IP = $db->escape($_SERVER['REMOTE_ADDR']);
    $text = $db->escape($text);
    $db->query(
            "INSERT INTO `imagelog`
             VALUES(NULL, {$ir['userid']}, " . time() . ", '$text', '$IP')");
}

/**
 * Request that an anti-CSRF verification code be issued for a particular form in the game.
 * @param string $formid A unique string used to identify this form to match up its submission with the right token.
 * @return string The code issued to be added to the form.
 */
function request_csrf_code(string $formid): string
{
    // Generate the token from a cryptographically secure source
    $token = bin2hex(random_bytes(16));
    // Insert/Update it
    $issue_time = time();
    $_SESSION["csrf_{$formid}"] =
            ['token' => $token, 'issued' => $issue_time];
    return $token;
}

/**
 * Request that an anti-CSRF verification code be issued for a particular form in the game, and return the HTML to be placed in the form.
 * @param string $formid A unique string used to identify this form to match up its submission with the right token.
 * @return string The HTML for the code issued to be added to the form.
 */
function request_csrf_html(string $formid): string
{
    return "<input type='hidden' name='verf' value='"
            . request_csrf_code($formid) . "' />";
}

/**
 * Check the CSRF code we received against the one that was registered for the form - return false if the request shouldn't be processed...
 * @param string $formid A unique string used to identify this form to match up its submission with the right token.
 * @param string $code The code the user's form input returned.
 * @return bool Whether the user provided a valid code or not
 */
function verify_csrf_code(string $formid, string $code): bool
{
    // Lookup the token entry
    // Is there a token in existence?
    if (!isset($_SESSION["csrf_{$formid}"])
            || !is_array($_SESSION["csrf_{$formid}"]))
    {
        // Obviously verification fails
        return false;
    }
    else
    {
        // From here on out we always want to remove the token when we're done - so don't return immediately
        $verified = false;
        $token = $_SESSION["csrf_{$formid}"];
        // Expiry time on a form?
        $expiry = 900; // hacky lol
        if ($token['issued'] + $expiry > time())
        {
            // It's ok, check the contents
            $verified = hash_equals((string)$token['token'], $code);
        } // don't need an else case - verified = false
        // Remove the token before finishing
        unset($_SESSION["csrf_{$formid}"]);
        return $verified;
    }
}

/**
 * Given a password input given by the user and their actual details,
 * determine whether the password entered was correct.
 *
 * Note that password-salt systems don't require the extra md5() on the $input.
 * This is only here to ensure backwards compatibility - that is,
 * a v2 game can be upgraded to use the password salt system without having
 * previously used it, without resetting every user's password.
 *
 * @param string $input The input password given by the user.
 * 						Should be without slashes.
 * @param string $salt 	The user's unique pass salt
 * @param string $pass	The user's encrypted password
 *
 * @return bool    true for equal, false for not (login failed etc)
 *
 */
function verify_user_password(string $input, string $salt, string $pass): bool
{
    if (is_password_hash($pass))
    {
        return password_verify($input, $pass);
    }
    // Legacy hashes from before password_hash(): salted md5, or the plain md5 of v2 (no salt)
    $legacy = ($salt === '') ? md5($input) : encode_password($input, $salt);
    return hash_equals($pass, $legacy);
}

/**
 * Hash a password for storage. New hashes carry their own salt, so pass_salt is stored as ''.
 *
 * @param string $password The password, without slashes.
 * @return string The hash to store in users.userpass.
 */
function hash_user_password(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Whether a stored users.userpass value was made by password_hash() (as opposed to a legacy md5 hash).
 */
function is_password_hash(string $pass): bool
{
    return password_get_info($pass)['algoName'] !== 'unknown';
}

/**
 * Whether a stored hash should be replaced on the next successful log-in:
 * every legacy md5 hash, and password_hash() hashes made with older options.
 */
function user_password_needs_rehash(string $pass): bool
{
    return !is_password_hash($pass) || password_needs_rehash($pass, PASSWORD_DEFAULT);
}

/**
 * Given a password and a salt, encode them the legacy (md5) way.
 * Only used to check old hashes; new passwords go through hash_user_password().
 *
 * @param string $password 		The password to be encoded
 * @param string $salt			The user's unique pass salt
 * @param bool $already_md5	Whether the specified password is already
 * 								a md5 hash. This would be true for legacy
 * 								v2 passwords.
 *
 * @return string	The resulting encoded password.
 */
function encode_password(string $password, string $salt, bool $already_md5 = false): string
{
    if (!$already_md5)
    {
        $password = md5($password);
    }
    return md5($salt . $password);
}

/**
 * Generate a salt to use to secure a user's password
 * from rainbow table attacks.
 *
 * @return string	The generated salt, 8 alphanumeric characters
 */
function generate_pass_salt(): string
{
    return bin2hex(random_bytes(4));
}

/**
 *
 * @return string The URL of the game.
 */
/**
 * The scheme the game was reached on, for building absolute redirects.
 * Honours a TLS-terminating proxy (X-Forwarded-Proto) as well as direct HTTPS.
 */
function game_url_scheme(): string
{
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
                || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    return $is_https ? 'https' : 'http';
}

/**
 * Flags for the game's session cookie. Call before every session_start():
 * HttpOnly and SameSite=Lax always, Secure when the request came over HTTPS.
 */
function set_session_cookie_params(): void
{
    if (session_status() !== PHP_SESSION_NONE || headers_sent())
    {
        return;
    }
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => game_url_scheme() === 'https',
    ]);
}

function determine_game_urlbase(): string
{
    $domain = $_SERVER['HTTP_HOST'];
    $turi = $_SERVER['REQUEST_URI'];
    $turiq = '';
    for ($t = strlen($turi) - 1; $t >= 0; $t--)
    {
        if ($turi[$t] != '/')
        {
            $turiq = $turi[$t] . $turiq;
        }
        else
        {
            break;
        }
    }
    $turiq = '/' . $turiq;
    if ($turiq == '/')
    {
        $domain .= substr($turi, 0, -1);
    }
    else
    {
        $domain .= str_replace($turiq, '', $turi);
    }
    return $domain;
}

/**
 * Check to see if this request was made via XMLHttpRequest.
 * Uses variables supported by most JS frameworks.
 *
 * @return bool Whether the request was made via AJAX or not.
 **/

function is_ajax(): bool
{
    return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && is_string($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH'])
                    === 'xmlhttprequest';
}

/**
 * Get the file size in bytes of a remote file, if we can.
 *
 * @param string $url	The url to the file
 *
 * @return int			The file's size in bytes, or 0 if we could
 * 						not determine its size.
 */

function get_filesize_remote(string $url): int
{
    // Retrieve headers
    if (strlen($url) < 8)
    {
        return 0; // no file
    }
    $is_ssl = false;
    /** @noinspection HttpUrlsUsage */
    if (str_starts_with($url, 'http://'))
    {
        $port = 80;
    }
    elseif (str_starts_with($url, 'https://') && extension_loaded('openssl'))
    {
        $port = 443;
        $is_ssl = true;
    }
    else
    {
        return 0; // bad protocol
    }
    // Break up url
    $url_parts = explode('/', $url);
    $host = $url_parts[2];
    unset($url_parts[2]);
    unset($url_parts[1]);
    unset($url_parts[0]);
    $path = '/' . implode('/', $url_parts);
    if (str_contains($host, ':'))
    {
        $host_parts = explode(':', $host);
        if (count($host_parts) == 2 && ctype_digit($host_parts[1]))
        {
            $port = (int) $host_parts[1];
            $host = $host_parts[0];
        }
        else
        {
            return 0; // malformed host
        }
    }
    $request =
            "HEAD {$path} HTTP/1.1\r\n" . "Host: {$host}\r\n"
                    . "Connection: Close\r\n\r\n";
    $fh = fsockopen(($is_ssl ? 'ssl://' : '') . $host, $port);
    if ($fh === false)
    {
        return 0;
    }
    fwrite($fh, $request);
    $headers = [];
    $total_loaded = 0;
    while (!feof($fh) && $line = fgets($fh, 1024))
    {
        if ($line == "\r\n")
        {
            break;
        }
        if (str_contains($line, ':'))
        {
            [$key, $val] = explode(':', $line, 2);
            $headers[strtolower($key)] = trim($val);
        }
        else
        {
            $headers[] = strtolower($line);
        }
        $total_loaded += strlen($line);
        if ($total_loaded > 50000)
        {
            // Stop loading garbage!
            break;
        }
    }
    fclose($fh);
    if (!isset($headers['content-length']))
    {
        return 0;
    }
    return (int) $headers['content-length'];
}

/**
 * Typecasting the player data array - tasty - to set values to have the expected data types.
 * Ideally, this engine should be updated to use db abstraction from column types.
 * Note: The match() array is not an exhaustive list, simply the types found in the default bundled dbdata.sql.
 * Note: At the time of writing, there are no overlapping column types. Consider that a growing project will likely hit this "gotcha!".
 * @param array $ir
 * @return void
 */
function set_userdata_data_types(array &$ir): void
{
    global $db, $_CONFIG;
    $types_query = $db->query('SELECT COLUMN_NAME AS colName, DATA_TYPE AS dataType FROM information_schema.COLUMNS WHERE COLUMNS.TABLE_SCHEMA = \''.$_CONFIG['database'].'\' AND COLUMNS.TABLE_NAME IN (\'users\', \'userstats\', \'houses\', \'jobs\', \'jobranks\')');
    $data = [];
    while ($row = $db->fetch_row($types_query)) {
        $data[$row['colName']] = match ($row['dataType']) {
            'tinyint', 'bool' => 'bool',
            'smallint', 'int', 'bigint' => 'int',
            'varchar', 'tinytext', 'smalltext', 'text', 'longtext', 'enum' => 'string',
            'float', 'decimal' => 'float',
            default => null,
        };
    }
    foreach ($ir as $column => $value) {
        if (array_key_exists($column, $data) && $data[$column] !== null) {
            settype($ir[$column], $data[$column]);
        }
    }
}

function get_site_settings(): array
{
    global $db;
    $set = [];
    $settq = $db->query('SELECT * FROM `settings`');
    while ($r = $db->fetch_row($settq)) {
        $set[$r['conf_name']] = $r['conf_value'];
        settype($set[$r['conf_name']], $r['data_type']);
    }
    return $set;
}

function userBox(int|string $target_id): string
{
    return $target_id;
}

/**
 * @param string|array $permissions
 * @param int|null $target_id
 * @return bool
 */
function check_access(string|array $permissions, ?int $target_id = null): bool
{
    global $db, $userid;
    // We want an array
    if (is_string($permissions)) {
        $permissions = [$permissions];
    }
    // We're quite permissive with formats allowed in $permissions, turn them back into "true" permission format
    $permissions = array_map(function ($permission) {
        return strtolower(str_replace([' ', '-'], '_', $permission));
    }, $permissions);
    // If target_id isn't provided, use the current user
    $target_id ??= (int)$userid;
    // Get the target's roles
    $get_user_roles = $db->query(
        'SELECT staff_role FROM users_roles WHERE userid = '.$target_id,
    );
    $target_roles = [];
    while ($role = $db->fetch_row($get_user_roles)) {
        $target_roles[] = $role['staff_role'];
    }
    // They don't have any
    if (!$target_roles) {
        return false;
    }
    // Get the corresponding role data
    $get_staff_roles = $db->query(
        'SELECT * FROM staff_roles WHERE id IN ('.implode(',', $target_roles).')',
    );
    $role_permissions = [];
    while ($row = $db->fetch_row($get_staff_roles)) {
        foreach ($row as $key => $value) {
            // id and name aren't permissions
            if (in_array($key, ['id', 'name'])) {
                continue;
            }
            // If the target has the `administrator` permission, grant all accesses
            if ($row['administrator']) {
                $value = true;
            }
            // If we've not already added it, and it's true, add it
            if (!array_key_exists($key, $role_permissions) && $value) {
                $role_permissions[] = $key;
            }
        }
    }
    // Check the given permissions against the roles' combined permissions
    $matches = array_intersect($role_permissions, $permissions);
    // No matches
    if (empty($matches)) {
        return false;
    }
    // No need to exit. Access granted!
    return true;
}

/**
 * @return bool
 */
function is_staff(): bool
{
    global $db, $userid;
    $preliminary = $db->query(
        'SELECT COUNT(*) FROM users_roles WHERE staff_role > 0 AND userid = '.$userid,
    );
    return $db->fetch_single($preliminary) > 0;
}

function get_online_staff(?int $online_cutoff = null): array
{
    global $db;
    $online_cutoff ??= time() - 900;
    $q = $db->query(
        'SELECT u.userid, u.username, u.laston
        FROM users AS u
        INNER JOIN users_roles AS ur ON ur.userid = u.userid
        WHERE ur.staff_role > 0 AND u.laston > ' .$online_cutoff. '
        GROUP BY u.userid
        ORDER BY userid'
    );
    $rows = [];
    while ($r = $db->fetch_row($q)) {
        $rows[] = $r;
    }
    $db->free_result($q);
    return $rows;
}
/** add this to sort the damn clock out **/

function getsecssince($ts, $type = "", $dowk = false) {
  if ($ts <= 0)
    return "Never";
  $secs = floor(gmtime() - $ts);
   $t = "";
  return $secs;
}

function gettimesince($ts, $type = "", $dowk = false) {
  if ($ts <= 0)
    return "Never";
  $mins = floor((gmtime() - $ts) / 60);
  $hours = floor($mins / 60);
  $mins -= $hours * 60;
  $days = floor($hours / 24);
  $hours -= $days * 24;
  $weeks = floor($days / 7);
  if ($dowk)
    $days -= $weeks * 7;
  $t = "";
  $timesince = "";
  if ($dowk) {
    if ($weeks > 0)
      $timesince .= "$weeks week" . ($weeks > 1 ? "s" : "");
  }
  if ($days > 0)
    $timesince .= " $days day" . ($days > 1 ? "s" : "");
  if ($hours > 0)
    $timesince .= " $hours hour" . ($hours > 1 ? "s" : "");
  if ($mins > 0)
    $timesince .= " $mins min" . ($mins > 1 ? "s" : "");
  if ($type == "days")
    return " $days day" . ($days > 1 || $days == 0 ? "s" : "");
  if (!$timesince)
    return "<1 min";
  else
    return $timesince;
}

function gettimeleft($tl) {
  $mins = floor(($tl - gmtime()) / 60);
  $hours = floor($mins / 60);
  $mins -= $hours * 60;
  $days = floor($hours / 24);
  $hours -= $days * 24;
  $weeks = floor($days / 7);
  $days -= $weeks * 7;
  $t = "";
  $timeleft = "";
  if ($weeks > 0)
    $timeleft .= "$weeks week" . ($weeks > 1 ? "s" : "");
  if ($days > 0)
    $timeleft .= " $days day" . ($days > 1 ? "s" : "");
  if ($hours > 0)
    $timeleft .= " $hours hour" . ($hours > 1 ? "s" : "");
  if ($mins > 0)
    $timeleft .= " $mins min" . ($mins > 1 ? "s" : "");
  if (!$timeleft)
    return "<1 min";
  else
    return $timeleft;
}
/* this section is the addition from Illusions */

///////////////////////////////////////////////////////////////
// ILLUSIONS 2026 GLOBALS FOR searching DROPDOWNS      //
/////////////////////////////////////////////////////////////
function putlog($file = "", $msg = "") {
  if (!$file) {
    $file = "error";
    $msg = "No file to write to!";
  }

	/* mysql logging */

	$value = explode(".", $file);

	$id = $value['0'];
	$type = $value['1'];

	
	$db->query("INSERT INTO `actionlogs` (`user`, `type`, `log`, `date`) VALUES ('".$id."', '".$type."', '".$msg."', '".strtotime("now")."')");

 
  $msg = stripslashes($msg);

  $msg = getgmt() . ": $msg\n";

}
function format_urls($s) {
  return preg_replace(
    "/(\A|[^=\]'\"a-zA-Z0-9])((http|ftp|https|ftps|irc):\/\/[^()<>\s]+)/i",
    "\\1<a href=\"\\2\">\\2</a>", $s);
}
function videohead() {
  global $db;

  echo "<!DOCTYPE html PUBLIC \"-//W3C//DTD XHTML 1.0 Transitional//EN\" \"http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd\">
  <html xmlns=\"http://www.w3.org/1999/xhtml\" xml:lang=\"en\" lang=\"en\">
  <head>";
  echo "<link rel=\"stylesheet\" href=\"$row[style]\" type=\"text/css\" /><link rel=\"stylesheet\" href=\"video.css\" type=\"text/css\" />";
}
function format_quotes($s) {
  while ($old_s != $s) {
    $old_s = $s;

    //find first occurrence of [/quote]
    $close = strpos($s, "[/quote]");
    if ($close === false)
      return $s;

    //find last [quote] before first [/quote]
    //note that there is no check for correct syntax
    //$open = _strlastpos(substr($s,0,$close), "[quote");
    $open = strripos(substr($s,0,$close), "[quote");
    if ($open === false)
      return $s;

    $quote = substr($s,$open,$close - $open + 8);

    //[quote]Text[/quote]
    $quote = preg_replace(
      "/\[quote\]\s*((\s|.)+?)\s*\[\/quote\]\s*/i",
      "</p><p style=\"font-weight: bold; margin-left:30px;\">Quote:</p><table style=\"margin-left: 25px; border: solid #292929 1px; padding: 3px;\"><tr><td><p style=\"margin: 0 0 0 0;\">\\1</p></td></tr></table><p>", $quote);

    //[quote=Author]Text[/quote]
    $quote = preg_replace(
      "/\[quote=(.+?)\]\s*((\s|.)+?)\s*\[\/quote\]\s*/i",
      "</p><p style=\"font-weight: bold; margin-left:30px;\">\\1 wrote:</p><table style=\"margin-left: 25px; border: solid #292929 1px; padding: 3px;\"><tr><td><p style=\"margin: 0 0 0 0;\">\\2</p></td></tr></table><p>", $quote);

    $s = substr($s,0,$open) . $quote . substr($s,$close + 8);
  }

  return $s;
}

function format_text($text) {
  global $smilies;

  $s = $text;

  // This just fixes things. ;)
  $s = str_replace(";)", ":wink:", $s);

  // Strip html
  $s = htmlspecialchars($s);

  // [*]
  $s = preg_replace("/\[\*\]/", "<li>", $s);

  // [b]Bold[/b]
  $s = preg_replace("/\[b\]((\s|.)+?)\[\/b\]/", "<b>\\1</b>", $s);

  // [center]center[/center]
  $s = preg_replace("/\[center\]((\s|.)+?)\[\/center\]/", "<center>\\1</center>", $s);

  // [i]Italic[/i]
  $s = preg_replace("/\[i\]((\s|.)+?)\[\/i\]/", "<i>\\1</i>", $s);

  // [u]Underline[/u]
  $s = preg_replace("/\[u\]((\s|.)+?)\[\/u\]/", "<u>\\1</u>", $s);

  // [u]Underline[/u]
  $s = preg_replace("/\[u\]((\s|.)+?)\[\/u\]/i", "<u>\\1</u>", $s);

  // [img]http://www/image.gif[/img]
  $s = preg_replace("/\[img\]([^\s'\"<>]+?)\[\/img\]/i", "<img style=\"border: none;\" src=\"\\1\" alt=\"img\" />", $s);

  // [imgw]http://www/image.gif[/imgw]
  $s = preg_replace("/\[imgw\]([^\s'\"<>]+?)\[\/imgw\]/i", "<img style=\"border: none; width:50%; height:50%;\" src=\"\\1\" alt=\"img\" /><br /><font size=\"-2\">This image has been resized.<a href=\"\\1\" target=\"_blank\">Click here</a> to see full-sized image</font><br />", $s);

  // [img=http://www/image.gif]
  $s = preg_replace("/\[img=([^\s'\"<>]+?)\]/i", "<img style=\"border: none;\" src=\"\\1\" alt=\"img\" />", $s);

  // [color=blue]Text[/color]
  $s = preg_replace(
    "/\[color=([a-zA-Z]+)\]((\s|.)+?)\[\/color\]/i",
    "<span style=\"color: \\1;\">\\2</span>", $s);

  // [color=#ffcc99]Text[/color]
  $s = preg_replace(
    "/\[color=(#[a-f0-9][a-f0-9][a-f0-9][a-f0-9][a-f0-9][a-f0-9])\]((\s|.)+?)\[\/color\]/i",
    "<span style=\"color: \\1;\">\\2</span>", $s);

  // [url=http://www.example.com]Text[/url]
  $s = preg_replace(
    "/\[url=([^()<>\s]+?)\]((\s|.)+?)\[\/url\]/i",
    "<a href=\"\\1\">\\2</a>", $s);

  // [url]http://www.example.com[/url]
  $s = preg_replace(
    "/\[url\]([^()<>\s]+?)\[\/url\]/i",
    "<a href=\"\\1\">\\1</a>", $s);

  // [flash]http://www.example.com[/flash]
  $s = preg_replace(
    "/\[flash=([0-9][0-9][0-9])x([0-9][0-9][0-9])\]([^()<>\s]+?)\[\/flash\]/i",
    "<object width=\"\\1\" height=\"\\2\"><param name=\"movie\" value=\"\\3\"></param><param name=\"wmode\" value=\"transparent\"></param><embed src=\"\\3\" type=\"application/x-shockwave-flash\" wmode=\"transparent\" width=\"\\1\" height=\"\\2\"></embed></object>", $s);

	// [youtube] video id number[/youtube]
  $s = preg_replace(
    "/\[youtube\]([^()<>\s]+?)\[\/youtube\]/i",
	"<iframe width=\"440\" height=\"350\" src=\"https://www.youtube.com/embed/\\1\" frameborder=\"0\" allowfullscreen autostart=\"false\"></iframe>", $s);
	
	// [coldstorage] video id number[/coldstorage]
	$s = preg_replace(
    "/\[coldstorage\]([^()<>\s]+?)\[\/coldstorage\]/i",
	"<iframe width=\"440\" height=\"100\" src=\"http://bandcamp.com/EmbeddedPlayer/v=2/track=\\1\" frameborder=\"0\" allowfullscreen autostart=\"false\"></iframe>", $s);
	
	// [coldalbum] video id number[/coldalbum]
	$s = preg_replace(
    "/\[coldalbum\]([^()<>\s]+?)\[\/coldalbum\]/i",
	"<border=10><iframe width=\"440\" height=\"150\" scrolling=\"auto\" src=\"http://bandcamp.com/EmbeddedPlayer/v=2/album=\\1\" frameborder=\"10\" allowfullscreen autostart=\"false\"></iframe></border>", $s);
	
	
	// [dailymotion]Video Id Number[/dailymotion]
  $s = preg_replace(
    "/\[dailymotion\]([^()<>\s]+?)\[\/dailymotion\]/i",
	"<border color=black border=5><iframe width=\"440\" height=\"350\" src=\"https://www.dailymotion.com/embed/video/\\1\" frameborder=\"0\" allowfullscreen autostart=\"false\"></iframe>", $s);
	
  // [size=4]Text[/size]
  $s = preg_replace(
    "/\[size=([1-7])\]((\s|.)+?)\[\/size\]/i",
    "<span style=\"font-size: \\1em;\">\\2</span>", $s);

  // [font=Arial]Text[/font]
  $s = preg_replace(
    "/\[font=([a-zA-Z ,]+)\]((\s|.)+?)\[\/font\]/i",
    "<span style=\"font-family: \\1;\">\\2</span>", $s);

  // Quotes
  $s = format_quotes($s);

  // URLs
  $s = format_urls($s);

  // Linebreaks
  $s = nl2br($s);

  // Maintain spacing
  $s = str_replace("  ", " &nbsp;", $s);

  /*reset($smilies);
  while (list($code, $url) = each($smilies))
    $s = str_replace($code, "<img src=\"images/smilies/$url\" title=\"" . htmlspecialchars($url) . "\" style=\"border: none;\" />", $s);*/

  // Fix a few problems that sqlesc() makes (sqlesc is more important than actually fixing this bug
  //$s = stripslashes($s);
  $s = str_replace("\\", "", $s);

  return $s;
}

/////

function sqltounix($s) {
  return mktime(substr($s, 11, 2), substr($s, 14, 2), substr($s, 17, 2), substr($s, 5, 2), substr($s, 8, 2), substr($s, 0, 4));
}
function sitemsg($title = "", $back = "", $msg = "") {
  global $ir;

  if ($ir) {
    echo "$title<p style=\"text-align: center;\">$msg</p>
    <hr style=\"width: 500px;\" /><p style=\"text-align: center;\"><strong></strong>[<a href=\"$back\"> RETURN </a>]<strong></strong></p>";
    die();
  }
  }
function pager($rpp, $count, $href, $opts = array()) {
  $pages = ceil($count / $rpp);

$pagedefault = ($opts["lastpagedefault"] ?? false) ? max(0, floor(($count - 1) / $rpp)) : 0;

								
					 
		
											  
						 
					   
   

  if (isset($_GET["page"])) {
    $page = 0 + $_GET["page"];
    if ($page < 0)
      $page = $pagedefault;
  }
  else
    $page = $pagedefault;

  $pager = "";

  $mp = $pages - 1;
  $as = "<b>&laquo;&nbsp;Prev</b>";
  if ($page >= 1) {
    $pager .= "<a href=\"{$href}page=" . ($page - 1) . "\">";
    $pager .= $as;
    $pager .= "</a>";
  }
  else
    $pager .= $as;
  $pager .= "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
  $as = "<b>Next&nbsp;&raquo;</b>";
  if ($page < $mp && $mp >= 0) {
    $pager .= "<a href=\"{$href}page=" . ($page + 1) . "\">";
    $pager .= $as;
    $pager .= "</a>";
  }
  else
    $pager .= $as;

  if ($count) {
    $pagerarr = array();
    $dotted = 0;
    $dotspace = 3;
    $dotend = $pages - $dotspace;
    $curdotend = $page - $dotspace;
    $curdotstart = $page + $dotspace;
    for ($i = 0; $i < $pages; $i++) {
      if (($i >= $dotspace && $i <= $curdotend) || ($i >= $curdotstart && $i < $dotend)) {
        if (!$dotted)
          $pagerarr[] = "...";
        $dotted = 1;
        continue;
      }
      $dotted = 0;
      $start = $i * $rpp + 1;
      $end = $start + $rpp - 1;
      if ($end > $count)
        $end = $count;
      //$text = "$start&nbsp;-&nbsp;$end";
      $text = ($i + 1);
      if ($i != $page)
        $pagerarr[] = "<a href=\"{$href}page=$i\"><b>$text</b></a>";
      else
        $pagerarr[] = "<b>$text</b>";
    }
    $pagerstr = join(" | ", $pagerarr);
    $pagertop = "<p style=\"text-align: center;\">$pager<br />$pagerstr</p>\n";
    $pagerbottom = "<p style=\"text-align: center;\">$pagerstr<br />$pager</p>\n";
  }
  else {
    $pagertop = "<p style=\"text-align: center;\">$pager</p>\n";
    $pagerbottom = $pagertop;
  }

  $start = $page * $rpp;

  return array($pagertop, $pagerbottom, "LIMIT $start,$rpp");
}
function sqlesc($x) {
  global $db;
  
  // Extract the raw MySQLi link object from the engine wrapper
  $link = is_object($db) && isset($db->connection_id) ? $db->connection_id : $db;
  
  // PHP 8 Fix: Explicitly cast $x to a string (string) to prevent TypeErrors on numbers
  return "'" . mysqli_real_escape_string($link, (string)$x) . "'";
}

////
function getname($userid = "", $url = true, $includesystem = false, $color = true, $npc = true) {
  if ($userid == 0 && $includesystem)
    return "<span style=\"color: #ff0000; font-weight: bold;\">SYSTEM</span>";
global $db, $ir, $r, $c, $h;
  $res = $db->query("SELECT * FROM users WHERE userid = {$ir['userid']}");
  $row = mysqli_fetch_array($res);

  $a1 = "NPC";
  $a2 = "";

  if (!$row)
    return "Invalid ID";
  elseif ($row['username']) {
    if ($url)
      $a1 = "<a href=\"viewuser.php?u={$ir['userid']}\">"; $a2 = "</a>";
    $name = $row['username'];
  }
  else {
    if ($url)
      $a1 = "<a href=\"viewuser.php?u={$ir['userid']}\">"; $a2 = "</a>";
    $name = $row['username'];
  }
/// below lines are just for color and staff
  if (!$url && !$color && !$npc)
    return $name;

  if ($row['user_level']) {
    switch ($row['user_level']) {
	case '0':
        return "$a1<span style=\"color: #00ff00;\">$name [NPC]</span>$a2";
        break;
      case '1':
        return "$a1<span style=\"color: #000000;\">$name</span>$a2";
        break;
      case '2':
        return "$a1<span style=\"color: #aa0000;\">$name [Admin]</span>$a2";
        break;
      case '3':
        return "$a1<span style=\"color: #00aaaa;\">$name</span>$a2";
        break;
      case '4':
        return "$a1<span style=\"color: #00aa00;\">$name</span>$a2";
        break;
      case '5':
        return "$a1<span style=\"color: #aa0000;\">$name</span>$a2";
        break;
    }
  }
  elseif ($row['user_level'] == 0)
    return "$a1<span style=\"color: #000000\">$name</span>$a2";
  else
    return $a1 . $name . $a2;
}
///////////////////////////////////////
///
																									  
									 
																			  
							
																	
								 

			  
		   

		  
						
						   
			 
																   
						   
   
		
			 
																   
						   
   
											
								
				 

					   
							 
		  
																												 
			  
			   
																			   
			  
			   
																			   
			  
			   
																			   
			  
			   
																			   
			  
			   
																			   
			  
	 
   
							  
																		  
	  
									  
  

   

function allusers($userid = "", $url = true, $includesystem = false, $color = true, $npc = true) {
if ($userid == 0 && $includesystem)
    return "<span style=\"color: #ff0000; font-weight: bold;\">SYSTEM</span>";
global $db, $ir, $r, $c, $h;
  $res = $db->query("SELECT * FROM users WHERE `userid` = $userid",$c);
  $r = mysqli_fetch_array($res);

  $a1 = "NPC";
  $a2 = "{$r['userid']}";

  if (!$r)
    return "Invalid ID";
  elseif ($r[username]) {
    if ($url)
      $a1 = "<a href=\"viewuser.php?u={$r['userid']}\">"; $a2 = "</a>";
    $name = $r[username];
  }
  else {
    if ($url)
      $a1 = "<a href=\"viewuser.php?u={$r['userid']}\">"; $a2 = "</a>";
    $name = $r[username];
  }
/// below lines are just for color and staff
  if (!$url && !$color && !$npc)
    return $name;
	
	elseif ($r[donatordays] > 0)
    return "$a1<span style=\"color: #CCCC8F\">$name</span>$a2";
  else
    return $a1 . $name . $a2;
	

if ($r[donatordays] < 1)
    return "$a1<span style=\"color: #FF0000\">$name</span>$a2";
  else
    return $a1 . $name . $a2;
}

////
function justme($userid = "", $url = true, $includesystem = false, $color = true) {
  if ($userid == 0 && $includesystem)
    return "<span style=\"color: #ff0000; font-weight: bold;\">SYSTEM</span>";
global $db, $ir, $r, $c, $h;
  $res = $db->query("SELECT username, donatordays FROM users WHERE userid = $ir[userid]");
  $row = mysqli_fetch_array($res);

  $a2 = "2";

  if (!$row)
    return "Invalid ID";
  else {
    if ($url)
      $a1 = "<a href=\"viewuser.php?u=$ir[userid]\">"; $a2 = "</a>";
    $name = $row[username];
  }
/// below lines are just for color and staff
  if (!$url && !$color)
    return $name;
    return $a1 . $name . $a2;
}
function unesc($x) {
    if (get_magic_quotes_gpc())
        return stripslashes($x);
    return $x;
}
function mkglobal($vars) {
    if (!is_array($vars))
        $vars = explode(":", $vars);
    foreach ($vars as $v) {
        if (isset($_GET[$v]))
            $GLOBALS[$v] = unesc($_GET[$v]);
        elseif (isset($_POST[$v]))
            $GLOBALS[$v] = unesc($_POST[$v]);
        else
            return 0;
    }
    return 1;
}
function getgmt() {
  return date("Y-m-d H:i:s");
}

function gmtime() {
      return strtotime(getgmt());
}
function module_dropdown($connection,$ddname="id",$selected=-1) 
{

$ret="<select name='$ddname' type='dropdown'>";
$res = @$db->query("SELECT id, name, academy_id, `lock` FROM modules ORDER BY id ASC");
if($selected == -1) { $first=0; } else { $first=1; }
while ($row = mysqli_fetch_array($res)) {
$ret.="\n<option value='{$row['id']}'";
if ($selected == $row['id'] || $first == 0) { $ret.=" selected='selected'";$first=1; } 
$ret.=">$row[name] <-----> $row[academy_id] <----></option>";
}
$ret.="\n</select>";
return $ret;
}

function academy_dropdown($connection,$ddname="id",$selected=-1) 
{

$ret="<select name='$ddname' type='dropdown'>";
$res = @$db->query("SELECT id, name FROM academy ORDER BY id ASC");
if($selected == -1) { $first=0; } else { $first=1; }
while ($row = mysqli_fetch_array($res)) {
$ret.="\n<option value='{$row['id']}'";
if ($selected == $row['id'] || $first == 0) { $ret.=" selected='selected'";$first=1; } 
$ret.=">$row[name]</option>";
}
$ret.="\n</select>";
return $ret;
}
function sareas_dropdown($connection,$ddname="id",$selected=-1) 
{
global $db;
$ret="<select name='$ddname' type='dropdown'>";
$res = @$db->query("SELECT * FROM s_areas ORDER BY url ASC");
if($selected == -1) { $first=0; } else { $first=1; }
while ($row = mysqli_fetch_array($res)) {
$ret.="\n<option value='{$row['id']}'";
if ($selected == $row['id'] || $first == 0) { $ret.=" selected='selected'";$first=1; } 
$ret.=">{$row['url']}</option>";
}
$ret.="\n</select>";
return $ret;
}
function sarealevel_dropdown($connection,$ddname="id",$selected=-1) 
{
global $db;
$ret="<select name='$ddname' type='dropdown'>";
$res = @$db->query("SELECT * FROM s_areas ORDER BY level ASC");
if($selected == -1) { $first=0; } else { $first=1; }
while ($row = mysqli_fetch_array($res)) {
$ret.="\n<option value='{$row['id']}'";
if ($selected == $row['id'] || $first == 0) { $ret.=" selected='selected'";$first=1; } 
$ret.=">{$row['level']}</option>";
}
$ret.="\n</select>";
return $ret;
}
function soutcomes_dropdown($connection,$ddname="id",$selected=-1) 
{
global $db;
$ret="<select name='$ddname' type='dropdown'>";
$res = @$db->query("SELECT * FROM s_outcomes ORDER BY area ASC");
if($selected == -1) { $first=0; } else { $first=1; }
while ($row = mysqli_fetch_array($res)) {
$ret.="\n<option value='{$row['id']}'";
if ($selected == $row['id'] || $first == 0) { $ret.=" selected='selected'";$first=1; } 
$ret.=">{$row['area']} ID =  [{$row['id']}] Type = [{$row['type']}]</option>";
}
$ret.="\n</select>";
return $ret;
}
function searanpc_dropdown($connection,$ddname="id",$selected=-1) 
{
global $db;
$ret="<select name='$ddname' type='dropdown'>";
$res = @$db->query("SELECT * FROM s_outcomes WHERE type='npc' ORDER BY area ASC");
if($selected == -1) { $first=0; } else { $first=1; }
while ($row = mysqli_fetch_array($res)) {
$ret.="\n<option value='{$row['id']}'";
if ($selected == $row['id'] || $first == 0) { $ret.=" selected='selected'";$first=1; } 
$ret.=">This NPC belongs to = [{$row['area']}] Area id [{$row['id']}]</option>";
}
$ret.="\n</select>";
return $ret;
}
function goodoutcomes_dropdown($connection,$ddname="id",$selected=-1) 
{
global $db;
$ret="<select name='$ddname' type='dropdown'>";
$res = @$db->query("SELECT * FROM s_outcomes WHERE type='good' ORDER BY area ASC");
if($selected == -1) { $first=0; } else { $first=1; }
while ($row = mysqli_fetch_array($res)) {
$ret.="\n<option value='{$row['id']}'";
if ($selected == $row['id'] || $first == 0) { $ret.=" selected='selected'";$first=1; } 
$ret.=">Good Outcome belongs to = [{$row['area']}] Area id [{$row['id']}]</option>";
}
$ret.="\n</select>";
return $ret;
}
function badoutcomes_dropdown($connection,$ddname="id",$selected=-1) 
{
global $db;
$ret="<select name='$ddname' type='dropdown'>";
$res = @$db->query("SELECT * FROM s_outcomes WHERE type='bad' ORDER BY area ASC");
if($selected == -1) { $first=0; } else { $first=1; }
while ($row = mysqli_fetch_array($res)) {
$ret.="\n<option value='{$row['id']}'";
if ($selected == $row['id'] || $first == 0) { $ret.=" selected='selected'";$first=1; } 
$ret.=">[{$row['area']}] Area id [{$row['id']}]</option>";
}
$ret.="\n</select>";
return $ret;
}
function neutraloutcomes_dropdown($connection,$ddname="id",$selected=-1) 
{
global $db;
$ret="<select name='$ddname' type='dropdown'>";
$res = @$db->query("SELECT * FROM s_outcomes WHERE type='neutral' ORDER BY area ASC");
if($selected == -1) { $first=0; } else { $first=1; }
while ($row = mysqli_fetch_array($res)) {
$ret.="\n<option value='{$row['id']}'";
if ($selected == $row['id'] || $first == 0) { $ret.=" selected='selected'";$first=1; } 
$ret.=">Neutral Outcome belongs to = [{$row['area']}] Area id [{$row['id']}]</option>";
}
$ret.="\n</select>";
return $ret;
}
/* add the theme drop down section */
function Theme_dropdown($connection,$ddname="Theme",$selected=-1)
{
global $db;
$ret="<select name='$ddname' type='dropdown'>";
$q=$db->query("SELECT * FROM theme WHERE ThemeLOCK='No' ORDER BY ThemeDATA ASC");
if($selected == -1) { $first=0; } else { $first=1; }
while($r=$db->fetch_row($q))
{
$ret.="\n<option value='{$r['ThemeDATA']}'";
if ($selected == $r['ThemeDATA'] || $first == 0) { $ret.=" selected='selected'";$first=1; }
$ret.= ">{$r['ThemeTITLE']}</option>";
}
$ret.="\n</select>";
return $ret;
}
/* start admin theme drop down */

function Theme_admin_dropdown($connection,$ddname="ThemeAdmin",$selected=-1)
{
global $db;
$ret="<select name='$ddname' type='dropdown'>";
$q=$db->query("SELECT ThemeID, ThemeTITLE, ThemeDATA, ThemeLOCK, FolderName, PrevName  FROM theme ORDER BY ThemeDATA ASC");
if($selected == -1) { $first=0; } else { $first=1; }
while($r=$db->fetch_row($q))
{
$ret.="\n<option value='{$r['ThemeID']}'";
if ($selected == $r['ThemeDATA'] || $first == 0) { $ret.=" selected='selected'";$first=1; }
$ret.= ">{$r['ThemeTITLE']} ID No {$r['ThemeID']} STATUS LOCKED ? {$r['ThemeLOCK']} </option>";
}
$ret.="\n</select>";
return $ret;
}


/* END THEMES */




/* End of Illusions Addition */
