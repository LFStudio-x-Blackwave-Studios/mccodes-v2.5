<?PHP
include"sglobals.php";
// Lists every script in the game folder, so administrators only
if (!check_access('administrator')) {
    echo 'You cannot access this area.
    <br />&gt; <a href="staff.php">Go Back</a>';
    $h->endpage();
    exit;
}
echo"<center><h1>Work files on your system</h1>";
echo"<br/><br/>workable file names click on file name to view it<br /><br />";
foreach (glob("*.php") as $filename) {
	
?>
<!DOCTYPE html>
<html>
<head>
<style>


body { 
  text-align: center; 
} 
  
table { 
float:center;
display: inline-table; 
} 
</style>
</head>
<?PHP
	
 echo '
 <table border="4" backround color="#bde9ba" cellpadding="0" width="25%" cellspacing="0" class="table">
  <tr style="text-align: center;">
  <th width="33%"><h3><a href="'.$filename.'" title="view '.$filename.'">'.$filename.'</a></h3></th>
   
  ';
    echo "</tr></table>";
	
}