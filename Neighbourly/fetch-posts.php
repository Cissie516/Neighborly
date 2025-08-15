<?php
session_start();
$loggedInUserID = $_SESSION['user_id'] ?? null;

$host="talsprddb02.int.its.rmit.edu.au";
$db="COSC3046_2502_G11";
$user="COSC3046_2502_G11";
$pass="4YE1GS9QXhIR";
$conn=new PDO("mysql:host=$host;dbname=$db;charset=utf8",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);

$suburbFilter   = isset($_GET['suburb']) ? [$_GET['suburb']] : [];
$interestFilter = $_GET['interests']    ?? [];
$sort           = $_GET['sort']         ?? 'newest';
$titleFilter    = $_GET['title']        ?? '';
$contentFilter  = $_GET['content']      ?? '';
$oldestFilter   = $_GET['date_oldest']  ?? '';
$newestFilter   = $_GET['date_newest']  ?? '';

$subs = $conn->query("SELECT id,name,postcode FROM suburb ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$ints = $conn->query("SELECT id,hobby FROM interest ORDER BY hobby")->fetchAll(PDO::FETCH_ASSOC);

$q="SELECT p.postID,p.userID,u.display_name,s.name suburbName,p.title,p.content,p.timePosted,p.location,
     GROUP_CONCAT(i.hobby) interests
   FROM post p
   JOIN user u ON p.userID=u.user_id
   JOIN suburb s ON p.location=s.id
   JOIN post_interest pi ON p.postID=pi.postID
   JOIN interest i ON pi.interestID=i.id
   WHERE p.parentID IS NULL and p.deletedByAuthor = 0";
$params=[]; $where=[];
if($suburbFilter){ $where[]="s.id=?"; $params[]=$suburbFilter[0]; }
if($interestFilter){
  $in=implode(',',array_fill(0,count($interestFilter),'?'));
  $where[]="i.id IN($in)";
  $params=array_merge($params,$interestFilter);
}
if($titleFilter!==''){ $where[]="p.title LIKE ?"; $params[]="%$titleFilter%"; }
if($contentFilter!==''){ $where[]="p.content LIKE ?"; $params[]="%$contentFilter%"; }
if($oldestFilter!==''){ $where[]="p.timePosted>=?"; $params[]=$oldestFilter; }
if($newestFilter!==''){ $where[]="p.timePosted<=?"; $params[]=$newestFilter; }
if($where) $q.=" AND ".implode(" AND ",$where);
$q.=" GROUP BY p.postID ORDER BY p.timePosted ".($sort==='oldest'?'ASC':'DESC');
$stmt=$conn->prepare($q);
$stmt->execute($params);

foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $post){
  echo "<div class='post' data-post-id='$post[postID]'>";
  echo "<div class='post-header'><strong>".htmlspecialchars($post['display_name'])."</strong> &middot; ".htmlspecialchars($post['suburbName'])."<br><small>Posted on ".htmlspecialchars($post['timePosted'])."</small><p>Interests: ".htmlspecialchars($post['interests'])."</p></div>";
  if($post['title']) echo "<h4 class='post-title'>".htmlspecialchars($post['title'])."</h4>";
  echo "<div class='post-content'><p>".htmlspecialchars($post['content'])."</p></div>";
  if(intval($loggedInUserID)===intval($post['userID'])){
    echo "<button class='edit-post-button' data-post-id='$post[postID]'>Edit</button>";
    echo "<button class='delete-post-button' data-post-id='$post[postID]'>Delete</button>";
    echo "<form class='edit-post-form' data-post-id='$post[postID]' style='display:none'>";
      echo "<input type='text' name='edit_title' value='".htmlspecialchars($post['title'])."' required>";
      echo "<textarea name='edit_content' rows='3' required>".htmlspecialchars($post['content'])."</textarea>";
      $cur='';
      foreach($subs as $s) if($s['id']==$post['location']){ $cur=htmlspecialchars("$s[name] $s[postcode]"); break; }
      echo "<label>Suburb</label>";
      echo "<input type='text' class='edit-suburb-search' autocomplete='off' value='$cur'>";
      echo "<input type='hidden' name='edit_suburb' class='edit-suburb-hidden' value='".htmlspecialchars($post['location'])."' required>";
      echo "<div class='dropdown-list edit-suburb-options'>";
        foreach($subs as $s) echo "<div class='dropdown-item' data-value='$s[id]'>".htmlspecialchars("$s[name] $s[postcode]")."</div>";
      echo "</div>";
      echo "<label>Interests</label><div class='interest-checkbox-group'>";
        $own=explode(',',$post['interests']);
        foreach($ints as $i) echo "<label><input type='checkbox' name='edit_interests[]' value='$i[id]'".(in_array($i['hobby'],$own)?' checked':'').">".htmlspecialchars($i['hobby'])."</label>";
      echo "</div>";
      echo "<button type='button' class='save-edit-button'>Save</button>";
    echo "</form>";
  }
  echo "</div>";
}
