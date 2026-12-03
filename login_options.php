<?PHP
global $db, $set;
if (!isset($set) || !is_array($set))
{
    exit; // only meant to be included by login.php
}
echo "</td></tr></table><br />";
if ($set['game_register'] == 'Yes') {
	echo <<<EOF
<a href="register.php" style="
  display: inline-block;
  padding: 12px 32px;
   background-image: url('images/nav_button.png');
  color: #ffffff;
  background-size: cover;
  background-repeat:   no-repeat;
   background-position: center center;
  font-family: Arial, sans-serif;
  font-size: 16px;
  font-weight: bold;
  text-decoration: none;
  border-radius: 6px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  transition: background 0.2s ease;
">
  Register New Account
</a><br><br>
EOF;
}
if ($set['game_demo'] == 'Yes') {
	echo <<<EOF
<a href="dummy_account.php" style="
  display: inline-block;
  padding: 12px 32px;
   background-image: url('images/nav_button.png');
  color: #ffffff;
  background-size: cover;
  background-repeat:   no-repeat;
   background-position: center center;
  font-family: Arial, sans-serif;
  font-size: 16px;
  font-weight: bold;
  text-decoration: none;
  border-radius: 6px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  transition: background 0.2s ease;
">
  Create Dummy Account
</a><br><br>
EOF;
}
?>