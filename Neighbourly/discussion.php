<?php
session_start();
if (isset($_GET['ajax_poll'])) {
  include 'poll.php';
  exit;
}
$notLoggedIn      = !isset($_SESSION['user_id']);
$loggedInUserID   = $_SESSION['user_id'] ?? null;
$loggedInUserName = $_SESSION['user_name'] ?? null;
$postError        = '';

require 'db-connection.php';

$suburbs       = $conn->query("SELECT id, name, postcode FROM suburb ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$interests     = $conn->query("SELECT id, hobby FROM interest ORDER BY hobby")->fetchAll(PDO::FETCH_ASSOC);
$suburbFilter   = isset($_GET['suburb'])       ? [$_GET['suburb']]   : [];
$interestFilter = $_GET['interests'] ?? [];
$sort           = $_GET['sort']       ?? 'newest';
$titleFilter    = $_GET['title']      ?? '';
$contentFilter  = $_GET['content']    ?? '';
$oldestFilter   = $_GET['date_oldest'] ?? '';
$newestFilter   = $_GET['date_newest'] ?? '';
$postIDParam    = $_GET['post']       ?? null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_post'])) {
    $title        = trim($_POST['title']   ?? '');
    $content      = trim($_POST['content'] ?? '');
    $location     = $_POST['suburb']       ?? '';
    $selInterests = $_POST['interests']    ?? [];
    if (empty($title))        $postError = "Post title is required.";
    elseif (empty($content))  $postError = "Post content is required.";
    elseif (empty($location)) $postError = "Please select a suburb.";
    elseif (empty($selInterests)) $postError = "Select at least one interest.";
    else {
        $stmt = $conn->prepare("INSERT INTO post (userID, location, title, content, timePosted, parentID) VALUES (?, ?, ?, ?, NOW(), NULL)");
        $stmt->execute([$loggedInUserID, $location, $title, $content]);
        $newID = $conn->lastInsertId();
        $stmt = $conn->prepare("INSERT INTO post_interest (postID, interestID) VALUES (?, ?)");
        foreach ($selInterests as $iid) $stmt->execute([$newID, $iid]);
        if (!empty($_FILES['attachments'])) {
            $files = $_FILES['attachments'];
            $count = min(2, count($files['name']));
            for ($i = 0; $i < $count; $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $tmp  = $files['tmp_name'][$i];
                    $data = file_get_contents($tmp);
                    $mime = mime_content_type($tmp);
                    $aStmt = $conn->prepare("INSERT INTO attachment (postID, data, mime) VALUES (?, ?, ?)");
                    $aStmt->execute([$newID, $data, $mime]);
                }
            }
        }
        header("Location: discussion.php?suburb=" . urlencode($location));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="resources/css/theme.css"/>
  <link rel="stylesheet" href="resources/css/style2.css"/>
  <link rel="stylesheet" href="resources/css/discussion-style.css"/>
  <script src="javascript/discussion_logic.js" defer></script>
  <title>Discussion</title>
</head>
<body>
<?php 
  require 'navbar.php'; 
  // Track page view
  $currentPage = $_SERVER['REQUEST_URI'];
  $pageTitle = 'Discussion Page';
  trackPage($currentPage, $pageTitle);  
?>

<div class="discussion-page">
<?php if ($notLoggedIn): ?>
  <div class="blur-overlay"></div>
  <div class="login-prompt card">
    <h2 class="text-section">You must be logged in to access this page.</h2>
    <a class="btn btn-primary" href="login.php">Log In</a>
  </div>
</div>
</body>
</html>
<?php exit(); endif; ?>

<?php if ($postIDParam):
    $stmt = $conn->prepare(
        "SELECT post.*, user.display_name, suburb.name AS suburbName,
                GROUP_CONCAT(interest.hobby SEPARATOR ', ') AS interests
         FROM post
         JOIN user ON post.userID = user.user_id
         JOIN suburb ON post.location = suburb.id
         JOIN post_interest ON post.postID = post_interest.postID
         JOIN interest ON post_interest.interestID = interest.id
         WHERE post.postID = ? AND post.deletedByAuthor = 0
         GROUP BY post.postID"
    );
    $stmt->execute([$postIDParam]);
    $singlePost = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($singlePost):
?>
<div class="discussion-page">
  <div class="discussion-layout thread-view">
    <!-- Sidebar with proper styling -->
    <aside class="discussion-sidebar">
      <div class="card">
        <div class="card-header">
          <h3 class="text-body" style="font-weight: 700; margin: 0;">Filters</h3>
        </div>
        <div class="card-content">
          <form id="filter-form" method="GET">
          <div class="form-group">
            <label class="form-label">Interests</label>
            <div class="interest-input-row" style="display:flex; gap:8px; align-items:center">
              <input type="text" class="form-control" placeholder="Search or add…" autocomplete="off" style="flex:1">
              <button type="button" class="btn btn-secondary">Add</button>
            </div>
            <div class="interest-scroll-box" style="display:none;max-height:160px;overflow-y:auto;margin-top:8px;
                border:1px solid var(--input-border);padding:8px;border-radius:6px;background:var(--light-bg)">
              <?php $own = explode(', ', $singlePost['interests']); foreach($interests as $i): ?>
              <div class="interest-checkbox">
                <label>
                  <input type="checkbox" name="edit_interests[]" value="<?= $i['id'] ?>"
                    <?= in_array($i['hobby'], $own) ? 'checked' : '' ?>>
                  <?= htmlspecialchars($i['hobby']) ?>
                </label>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
            <?php if ($suburbFilter): ?>
            <div class="form-group">
              <label class="form-label">Interest</label>
              <input type="text" id="interest-search" placeholder="Search..." class="form-control mb-sm">
              <div class="filter-scroll-box" id="interest-options">
                <?php foreach ($interests as $i): ?>
                  <label class="filter-option">
                    <input type="checkbox" name="interests[]" value="<?= $i['id'] ?>"
                      <?= in_array($i['id'], $interestFilter) ? 'checked' : '' ?>
                      onchange="this.form.submit()">
                    <?= htmlspecialchars($i['hobby']) ?>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endif; ?>
          </form>
        </div>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="discussion-main">
      <div class="layout-container">
        <div class="thread-header">
          <button onclick="history.back()" class="btn btn-ghost back-button">
            <span>←</span> Back to Posts
          </button>
        </div>
        
        <article class="card thread-post" data-post-id="<?= intval($singlePost['postID']) ?>">
          <header class="card-header">
            <div class="post-meta">
              <strong class="text-body"><?= htmlspecialchars($singlePost['display_name']) ?></strong>
              <span class="text-small"> • <?= htmlspecialchars($singlePost['suburbName']) ?></span>
              <br>
              <small class="text-small">Posted on <?= htmlspecialchars($singlePost['timePosted']) ?></small>
              <p class="text-small mt-sm">Interests: <?= htmlspecialchars($singlePost['interests']) ?></p>
            </div>
          </header>
          
          <?php if (!empty($singlePost['title'])): ?>
            <h1 class="text-section thread-title"><?= htmlspecialchars($singlePost['title']) ?></h1>
          <?php endif; ?>
          
          <div class="card-content">
            <div class="thread-content">
              <p class="text-body"><?= htmlspecialchars($singlePost['content']) ?></p>
            </div>
          </div>
          
          <?php
            $attStmt = $conn->prepare("SELECT data, mime FROM attachment WHERE postID = ?");
            $attStmt->execute([$singlePost['postID']]);
            $atts = $attStmt->fetchAll(PDO::FETCH_ASSOC);
            if ($atts):
          ?>
          <div class="attachment-container">
            <?php foreach ($atts as $a):
              $b64 = base64_encode($a['data']);
            ?>
              <img class="post-attachment" src="data:<?= $a['mime'] ?>;base64,<?= $b64 ?>" alt="Post attachment">
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          
          <?php if ($loggedInUserID && intval($loggedInUserID) === intval($singlePost['userID'])): ?>
          <div class="post-actions">
            <button class="btn btn-secondary btn-sm edit-post-button" data-post-id="<?= $singlePost['postID'] ?>">Edit Post</button>
            <button class="btn btn-ghost btn-sm delete-post-button" data-post-id="<?= $singlePost['postID'] ?>">Delete Post</button>
          </div>
          
          <div class="edit-post-form card" data-post-id="<?= $singlePost['postID'] ?>" style="display:none">
            <div class="card-header">
              <h3 class="text-body" style="font-weight: 700; margin: 0;">Edit Post</h3>
            </div>
            <div class="card-content">
              <div class="form-group">
                <label class="form-label">Title</label>
                <input type="text" name="edit_title" value="<?= htmlspecialchars($singlePost['title']) ?>" required class="form-control">
              </div>
              <div class="form-group">
                <label class="form-label">Content</label>
                <textarea name="edit_content" rows="5" required class="form-control"><?= htmlspecialchars($singlePost['content']) ?></textarea>
              </div>
              <div class="form-group">
                <label class="form-label">Suburb</label>
                <input type="text" class="edit-suburb-search form-control" autocomplete="off">
                <input type="hidden" name="edit_suburb" class="edit-suburb-hidden" value="<?= htmlspecialchars($singlePost['location']) ?>" required>
                <div class="dropdown-list edit-suburb-options">
                  <?php foreach($suburbs as $s): ?>
                  <div class="dropdown-item" data-value="<?= $s['id'] ?>"><?= htmlspecialchars("{$s['name']} {$s['postcode']}") ?></div>
                  <?php endforeach; ?>
                </div>
              </div>
              <div class="form-group">
                <label class="form-label">Interests</label>
                <div class="interest-input-row" style="display: flex; gap: 8px; align-items: center;">
                  <input type="text" class="form-control" placeholder="Search or add..." autocomplete="off" style="flex:1;">
                  <button type="button" class="btn btn-secondary">Add</button>
                </div>
                <div class="interest-scroll-box" style="display: none; max-height: 160px; overflow-y: auto; margin-top: 8px; border: 1px solid var(--input-border); padding: 8px; border-radius: 6px; background: var(--light-bg);">
                  <?php foreach ($interests as $i): ?>
                  <div class="interest-checkbox">
                    <label>
                      <input type="checkbox" name="edit_interests[]" value="<?= $i['id'] ?>" <?= in_array($i['hobby'], $own) ? 'checked' : '' ?>>
                      <?= htmlspecialchars($i['hobby']) ?>
                    </label>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
              <div class="form-actions">
                <button type="button" class="btn btn-primary save-edit-button">Save Changes</button>
                <button type="button" class="btn btn-ghost cancel-edit-button">Cancel</button>
              </div>
            </div>
          </div>
          <?php endif; ?>
        </article>
        
        <section class="replies-section">
          <div class="replies-header">
            <h2 class="text-section">Replies</h2>
          </div>
          <div class="replies" id="replies-area">
            <div class="loading-message">
              <p class="text-body">Loading replies...</p>
            </div>
          </div>
          
          <div class="reply-form-container">
            <form id="reply-form" class="card">
              <div class="card-header">
                <h3 class="text-body" style="font-weight: 700; margin: 0;">Add a Reply</h3>
              </div>
              <div class="card-content">
                <div class="form-group">
                  <textarea name="reply_content" rows="4" required class="form-control" placeholder="Share your thoughts..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Post Reply</button>
              </div>
            </form>
          </div>
        </section>
        
        <script>
        // Load replies for this specific post
        document.addEventListener('DOMContentLoaded', function() {
          const postId = <?= intval($singlePost['postID']) ?>;
          if (postId) {
            fetchReplies(postId);
          }
        });
        
        function fetchReplies(pid) {
          fetch("get-replies.php?parentID=" + pid)
            .then(r => r.json())
            .then(rs => {
              const c = document.getElementById("replies-area");
              c.innerHTML = rs.length === 0 ? "<p>No replies yet.</p>" : "";
              rs.forEach(reply => {
                const sb = reply.suburbName ? ` &middot; ${reply.suburbName}` : "";
                c.innerHTML += `
                  <div class="reply">
                    <strong>${reply.display_name}</strong>${sb}<br>
                    <small>${reply.timePosted}</small>
                    <p>${reply.content}</p>
                  </div>`;
              });
            })
            .catch(() => document.getElementById("replies-area").innerHTML = "<p>Error loading replies.</p>");
        }
        </script>
      </div>
    </main>
  </div>
</div>
</body>
</html>
<?php
    exit();
    endif;
endif;
?>

<div class="discussion-page">
<div class="discussion-layout">
  <!-- Sidebar -->
  <aside class="discussion-sidebar">
    <div class="card">
      <div class="card-header">
        <h3 class="text-body" style="font-weight: 700; margin: 0;">Filters</h3>
      </div>
      <div class="card-content">
        <form id="filter-form" method="GET">
          <div class="form-group">
            <label class="form-label">Select Suburb</label>
            <input type="text" id="suburb-search" placeholder="Search..." class="form-control mb-sm">
            <div class="filter-scroll-box" id="suburb-options">
              <?php foreach ($suburbs as $s): ?>
                <label class="filter-option">
                  <input type="radio" name="suburb" value="<?= $s['id'] ?>"
                    <?= in_array($s['id'], $suburbFilter) ? 'checked' : '' ?>
                    onchange="this.form.submit()">
                  <?= htmlspecialchars($s['name'] . ' ' . $s['postcode']) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
          <?php if ($suburbFilter): ?>
          <div class="form-group">
            <label class="form-label">Interest</label>
            <input type="text" id="interest-search" placeholder="Search..." class="form-control mb-sm">
            <div class="filter-scroll-box" id="interest-options">
              <?php foreach ($interests as $i): ?>
                <label class="filter-option">
                  <input type="checkbox" name="interests[]" value="<?= $i['id'] ?>"
                    <?= in_array($i['id'], $interestFilter) ? 'checked' : '' ?>
                    onchange="this.form.submit()">
                  <?= htmlspecialchars($i['hobby']) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </aside>

  <!-- Main Content -->
  <main class="discussion-main">
    <div class="layout-container">
      <?php if ($suburbFilter): ?>
      <div class="content-wrapper">
        <div class="posts-content">
          <?php
          // Query logic
          $query = "SELECT post.postID, post.userID, user.display_name, suburb.name AS suburbName,
                           post.title, post.content, post.timePosted, post.location,
                           GROUP_CONCAT(interest.hobby SEPARATOR ', ') AS interests
                    FROM post
                    JOIN user ON post.userID = user.user_id
                    JOIN suburb ON post.location = suburb.id
                    JOIN post_interest ON post.postID = post_interest.postID
                    JOIN interest ON post_interest.interestID = interest.id
                    WHERE post.parentID IS NULL AND post.deletedByAuthor = 0";
          $params = [$suburbFilter[0]];
          $where  = ["suburb.id = ?"];
          if ($interestFilter) {
              $in  = str_repeat('?,', count($interestFilter)-1) . '?';
              $where[] = "interest.id IN ($in)";
              $params = array_merge($params, $interestFilter);
          }
          if ($titleFilter !== '') {
              $where[]  = "post.title LIKE ?";
              $params[] = "%$titleFilter%";
          }
          if ($contentFilter !== '') {
              $where[]  = "post.content LIKE ?";
              $params[] = "%$contentFilter%";
          }
          if ($oldestFilter !== '') {
              $where[]  = "post.timePosted >= ?";
              $params[] = $oldestFilter;
          }
          if ($newestFilter !== '') {
              $where[]  = "post.timePosted <= ?";
              $params[] = $newestFilter;
          }
          $query .= ' AND ' . implode(' AND ', $where);
          $query .= " GROUP BY post.postID ORDER BY post.timePosted " . ($sort==='oldest'?'ASC':'DESC');
          $stmt = $conn->prepare($query);
          $stmt->execute($params);
          $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
          $suburbName = '';
          foreach ($suburbs as $s) {
              if ($s['id']==$suburbFilter[0]) { $suburbName = htmlspecialchars($s['name']); break; }
          }
          ?>
          
          <h1 class="text-hero"><?= $suburbName ?></h1>
          
          <!-- Post Form with Progressive Disclosure -->
          <section class="post-form">
            <h3 class="text-section" style="margin-top: 0;">Create a Post</h3>
            <?php if ($postError): ?>
              <div class="alert alert-error mb-lg"><?= htmlspecialchars($postError) ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
              <textarea name="content" rows="4" placeholder="What do you want to share?" required class="form-control"></textarea>
              <div class="form-group">
                <input type="text" name="title" placeholder="Enter a title" required class="form-control">
              </div>
              <input type="hidden" name="suburb" value="<?= htmlspecialchars($suburbFilter[0] ?? '') ?>">
              <div class="form-group">
                <label class="form-label">Interests</label>
                <div class="interest-input-row" style="display: flex; gap: 8px; align-items: center;">
                  <input type="text" id="new-interest-search" class="form-control" placeholder="Search or add..." autocomplete="off" style="flex:1;">
                  <button type="button" class="btn btn-secondary" id="new-interest-add">Add</button>
                </div>
                <div class="interest-scroll-box" id="new-interest-box" style="display: none; max-height: 160px; overflow-y: auto; margin-top: 8px; border: 1px solid var(--input-border); padding: 8px; border-radius: 6px; background: var(--light-bg);">
                  <?php foreach ($interests as $i): ?>
                    <div class="interest-checkbox">
                      <label>
                        <input type="checkbox" name="interests[]" value="<?= $i['id'] ?>">
                        <?= htmlspecialchars($i['hobby']) ?>
                      </label>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
              <div class="form-group">
                <label class="form-label">Attachments (optional)</label>
                <input type="file" name="attachments[]" accept="image/*" multiple class="form-control">
              </div>
              <button type="submit" name="submit_post" class="btn btn-primary">Post</button>
            </form>
          </section>

          <div class="control-actions" style="display: flex; gap: 12px; margin-bottom: 16px;">
            <button type="button" class="btn btn-secondary" id="poll-button">
              <span class="material-symbols-outlined">poll</span>
              Show Poll
            </button>

            <button type="button" class="btn btn-secondary" id="discussion-filter-toggle">
              <span class="material-symbols-outlined">filter_list</span>
              Filters
            </button>
          </div>

          <!-- Sort and Filter Bar -->
          <div class="card filter-card" style="display:none">
            <div class="card-content">
              <form id="sort-form" method="GET" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">

                <!-- Filter Section -->
                <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 12px; flex-grow: 1;">
                  <label class="form-label" style="margin: 0; min-width: 65px;">Filter by</label>
                  <input type="hidden" name="suburb" value="<?= htmlspecialchars($suburbFilter[0]) ?>">
                  <?php foreach ($interestFilter as $id): ?>
                    <input type="hidden" name="interests[]" value="<?= htmlspecialchars($id) ?>">
                  <?php endforeach; ?>
                  <input type="text" name="title" placeholder="Title" value="<?= htmlspecialchars($titleFilter) ?>" style="max-width: 150px; border: 1px solid #0D0D4D; border-radius: 8px; padding: 6px;">
                  <input type="text" name="content" placeholder="Content" value="<?= htmlspecialchars($contentFilter) ?>" style="max-width: 150px; border: 1px solid #0D0D4D; border-radius: 8px; padding: 6px;">
                  <label>From</label>
                  <input type="date" name="date_oldest" value="<?= htmlspecialchars($oldestFilter) ?>" style="max-width: 130px; border: 1px solid #0D0D4D; border-radius: 8px; padding: 6px;">
                  <label>To</label>
                  <input type="date" name="date_newest" value="<?= htmlspecialchars($newestFilter) ?>" style="max-width: 130px; border: 1px solid #0D0D4D; border-radius: 8px; padding: 6px;">
                  <button type="submit" class="btn btn-ghost btn-sm" style="padding: 6px 12px; border: 1px solid #0D0D4D; border-radius: 8px; background: white; color: #0D0D4D;">Apply</button>
                  <button type="button" class="btn btn-ghost btn-sm" style="padding: 6px 12px; border: 1px solid #0D0D4D; border-radius: 8px; background: white; color: #0D0D4D;" onclick="clearFilters()">Clear</button>                
                </div>

                <!-- Sort Section -->
                <div style="display: flex; align-items: center; gap: 8px; white-space: nowrap;">
                  <label for="sort" class="form-label" style="margin: 0;">Sort by</label>
                  <select name="sort" id="sort" style="max-width: 120px; border: 1px solid #0D0D4D; border-radius: 8px; padding: 6px;">
                    <option value="newest"<?= $sort==='newest'?' selected':'' ?>>Newest</option>
                    <option value="oldest"<?= $sort==='oldest'?' selected':'' ?>>Oldest</option>
                  </select>
                </div>
              </form>
            </div>
          </div>

          <div class="posts-area">
            <?php foreach ($posts as $p): ?>
              <article class="card post" data-post-id="<?= $p['postID'] ?>" style="cursor: pointer;">
                <header class="card-header">
                  <div class="post-meta">
                    <strong class="text-body"><?= htmlspecialchars($p['display_name']) ?></strong>
                    <span class="text-small"> • <?= htmlspecialchars($p['suburbName']) ?></span>
                    <br>
                    <small class="text-small">Posted on <?= htmlspecialchars($p['timePosted']) ?></small>
                    <p class="text-small mt-sm">Interests: <?= htmlspecialchars($p['interests']) ?></p>
                  </div>
                </header>
                
                <?php if ($p['title']): ?>
                  <h3 class="text-body" style="font-weight: 700;"><?= htmlspecialchars($p['title']) ?></h3>
                <?php endif; ?>
                
                <div class="card-content">
                  <p class="text-body"><?= htmlspecialchars($p['content']) ?></p>
                </div>
                
                <?php
                  $attStmt = $conn->prepare("SELECT data, mime FROM attachment WHERE postID = ?");
                  $attStmt->execute([$p['postID']]);
                  $atts = $attStmt->fetchAll(PDO::FETCH_ASSOC);
                  if ($atts):
                ?>
                <div class="attachment-container">
                  <?php foreach ($atts as $a):
                    $b64 = base64_encode($a['data']);
                  ?>
                    <img class="post-attachment" src="data:<?= $a['mime'] ?>;base64,<?= $b64 ?>" alt="Post attachment">
                  <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($loggedInUserID && intval($loggedInUserID) === intval($p['userID'])): ?>
                  <div class="post-actions mt-lg" onclick="event.stopPropagation();">
                    <button class="btn btn-secondary btn-sm edit-post-button" data-post-id="<?= $p['postID'] ?>">Edit</button>
                    <button class="btn btn-ghost btn-sm delete-post-button" data-post-id="<?= $p['postID'] ?>">Delete</button>
                  </div>
                  
                  <form class="edit-post-form card mt-lg" data-post-id="<?= $p['postID'] ?>" style="display:none" onclick="event.stopPropagation();">
                    <div class="card-content">
                      <div class="form-group">
                        <input type="text" name="edit_title" value="<?= htmlspecialchars($p['title']) ?>" required class="form-control">
                      </div>
                      <div class="form-group">
                        <textarea name="edit_content" rows="3" required class="form-control"><?= htmlspecialchars($p['content']) ?></textarea>
                      </div>
                      <div class="form-group">
                        <label class="form-label">Suburb</label>
                        <input type="text" class="edit-suburb-search form-control" autocomplete="off" value="<?= htmlspecialchars($p['suburbName']) ?>">
                        <input type="hidden" name="edit_suburb" class="edit-suburb-hidden" value="<?= htmlspecialchars($p['location']) ?>" required>
                        <div class="dropdown-list edit-suburb-options">
                          <?php foreach($suburbs as $s): ?>
                          <div class="dropdown-item" data-value="<?= $s['id'] ?>"><?= htmlspecialchars("{$s['name']} {$s['postcode']}") ?></div>
                          <?php endforeach; ?>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="form-label">Interests</label>
                        <div class="interest-input-row" style="display:flex;gap:8px;align-items:center">
                          <input type="text" class="form-control" placeholder="Search or add…" autocomplete="off" style="flex:1">
                          <button type="button" class="btn btn-secondary">Add</button>
                        </div>
                        <div class="interest-scroll-box" style="display:none;max-height:160px;overflow-y:auto;margin-top:8px;
                            border:1px solid var(--input-border);padding:8px;border-radius:6px;background:var(--light-bg)">
                          <?php $own = explode(', ', $p['interests']); foreach($interests as $i): ?>
                          <div class="interest-checkbox">
                            <label>
                              <input type="checkbox" name="edit_interests[]" value="<?= $i['id'] ?>"
                                <?= in_array($i['hobby'], $own) ? 'checked' : '' ?>>
                              <?= htmlspecialchars($i['hobby']) ?>
                            </label>
                          </div>
                          <?php endforeach; ?>
                        </div>
                      </div>
                      </div>
                      <button type="button" class="btn btn-primary save-edit-button">Save</button>
                    </div>
                  </form>
                <?php endif; ?>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
        
        <aside class="poll-panel">
          <?php include 'poll-create-ui.php'; ?>
          <?php include 'poll.php'; ?>
        </aside>
      </div>
      <?php else: ?>
        <div class="card text-center">
          <div class="card-content">
            <h2 class="text-section">Please select a suburb to view posts.</h2>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </main>
</div>

</body>
</html>