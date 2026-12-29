<?php 
include 'db_connect.php';
$aid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$res = $conn->query("SELECT  a.*,v.position FROM application a inner join vacancy v on v.id = a.position_id where a.id=".$aid);
$application = $res ? $res->fetch_array() : null;
if($application){
	foreach($application as $k => $v){
		$$k = $v;
	}
}
$fname = '';
if(!empty($resume_path)){
       $parts = explode('_',$resume_path);
       unset($parts[0]);
       $fname = implode("_",$parts);
}
?>
<div class="container-fluid">
	<div class="col-md-12">
		<p><b>Applied for :</b><?php echo $position ?></p>
		<p><b>Name :</b><?php echo ucwords($lastname.', '.$firstname.' '.$middlename) ?></p>
		<p><b>Gender :</b><?php echo $gender ?></p>
		<p><b>Address :</b><?php echo $address ?></p>
		<p><b>Email :</b><?php echo $email ?></p>
		<p><b>Cover Letter :</p>
			<hr>
		<?php echo !empty($cover_letter) ? str_replace("\n","<br>",html_entity_decode($cover_letter)) : 'None'; ?>
		<hr>
		<p><b>Resume</p>
			<a href="download.php?id=<?php echo $_GET['id'] ?>" target="_blank"><?php echo $fname ?></a>

	</div>
</div>