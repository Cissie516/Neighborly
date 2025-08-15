<?php
$userID   = intval($_SESSION['user_id'] ?? 0);
$suburbID = intval($_GET['suburb'] ?? 0);

require "db-connection.php";

$pdo = new PDO("mysql:host=$host; dbname=$db; charset=utf8mb4", $user, $password, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);

if (!$userID || !$suburbID) exit;

$stmt = $pdo->prepare("
  SELECT pollID
    FROM polls
   WHERE active=1 AND suburbID=:suburb
   LIMIT 1
");
$stmt->execute(['suburb'=>$suburbID]);
$poll = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$poll) exit;

$pollID = intval($poll['pollID']);

// Handle form submissions (keep your exact logic)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['option'])) {
    $opt = intval($_POST['option']);
    $chk = $pdo->prepare("SELECT COUNT(*) FROM poll_votes WHERE pollID=? AND userID=?");
    $chk->execute([$pollID, $userID]);
    if ($chk->fetchColumn() > 0) {
      $pdo->prepare("UPDATE poll_votes SET categoryOptionID=?, vote_time=NOW() WHERE pollID=? AND userID=?")->execute([$opt, $pollID, $userID]);
    } else {
      $pdo->prepare("INSERT INTO poll_votes (pollID, categoryOptionID, userID, vote_time) VALUES (?, ?, ?, NOW())")->execute([$pollID, $opt, $userID]);
    }
  }

  if (isset($_POST['timeOption'])) {
    $opt = intval($_POST['timeOption']);
    $chk = $pdo->prepare("SELECT COUNT(*) FROM poll_votes WHERE pollID=? AND userID=?");
    $chk->execute([$pollID, $userID]);
    if ($chk->fetchColumn() > 0) {
      $pdo->prepare("UPDATE poll_votes SET timeOptionID=?, vote_time=NOW() WHERE pollID=? AND userID=?")->execute([$opt, $pollID, $userID]);
    } else {
      $pdo->prepare("INSERT INTO poll_votes (pollID, timeOptionID, userID, vote_time) VALUES (?, ?, ?, NOW())")->execute([$pollID, $opt, $userID]);
    }
  }

  // Add new time option
  if (!empty($_POST['newTimeOption']) && isset($_POST['add_time_flag'])) {
    $newTime = $_POST['newTimeOption'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM poll_time_options WHERE pollID = ? AND meetingTime = ?");
    $stmt->execute([$pollID, $newTime]);
    if ($stmt->fetchColumn() == 0) {
      $stmt = $pdo->prepare("INSERT INTO poll_time_options (pollID, meetingTime) VALUES (?, ?)");
      $stmt->execute([$pollID, $newTime]);
    }
  }

  // Add new category option
  if (!empty($_POST['newCategoryOption']) && isset($_POST['add_category_flag'], $_POST['categoryID'])) {
    $newText = trim($_POST['newCategoryOption']);
    $categoryID = intval($_POST['categoryID']);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM poll_category_options WHERE categoryID=? AND text=?");
    $stmt->execute([$categoryID, $newText]);
    if ($stmt->fetchColumn() == 0) {
      $stmt = $pdo->prepare("INSERT INTO poll_category_options (categoryID, text) VALUES (?, ?)");
      $stmt->execute([$categoryID, $newText]);
    }
  }
}

// Add new category/question
if (!empty($_POST['newCategoryName']) && isset($_POST['add_question_flag'])) {
  $newName = trim($_POST['newCategoryName']);
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM poll_category WHERE pollID = ? AND name = ?");
  $stmt->execute([$pollID, $newName]);
  if ($stmt->fetchColumn() == 0) {
    $stmt = $pdo->prepare("INSERT INTO poll_category (pollID, name) VALUES (?, ?)");
    $stmt->execute([$pollID, $newName]);
  }
}

// Get current user's time vote
$currentTime = $pdo->prepare("SELECT timeOptionID FROM poll_votes WHERE pollID=? AND userID=?");
$currentTime->execute([$pollID, $userID]);
$currentTimeOptionId = $currentTime->fetchColumn();

// Get time options (using your exact query with correct column names)
$timeOpts = $pdo->prepare("
  SELECT o.timeOptionID, o.meetingTime, COUNT(v.voteID) AS votes
    FROM poll_time_options o 
    LEFT JOIN poll_votes v on o.timeOptionID = v.timeOptionID
    WHERE o.pollID = ?
  GROUP BY o.timeOptionID
  ORDER BY o.timeOptionID
");
$timeOpts->execute([$pollID]);
$timeRows = $timeOpts->fetchAll(PDO::FETCH_ASSOC);
$timeTotal = array_sum(array_column($timeRows,'votes'));

// Get categories (using your exact query structure)
$categoryStmt = $pdo->prepare("
  SELECT c.categoryID, c.name AS categoryName
  FROM poll_category c
  WHERE c.pollID = ?
  ORDER BY c.categoryID
");
$categoryStmt->execute([$pollID]);
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Build category data (keep your exact logic)
$categoryData = [];
foreach ($categories as $cat) {
  $categoryID = $cat['categoryID'];
  $optionsStmt = $pdo->prepare("
    SELECT o.optionID, o.text, COUNT(v.voteID) AS votes
    FROM poll_category_options o
    LEFT JOIN poll_votes v ON v.categoryOptionID = o.optionID AND v.pollID = ?
    WHERE o.categoryID = ?
    GROUP BY o.optionID
    ORDER BY o.optionID
  ");
  $optionsStmt->execute([$pollID, $categoryID]);
  $options = $optionsStmt->fetchAll(PDO::FETCH_ASSOC);
  $totalVotes = array_sum(array_column($options, 'votes'));

  $userVoteStmt = $pdo->prepare("SELECT categoryOptionID FROM poll_votes WHERE pollID = ? AND userID = ?");
  $userVoteStmt->execute([$pollID, $userID]);
  $userVote = $userVoteStmt->fetchColumn();

  $categoryData[] = [
    'name' => $cat['categoryName'],
    'categoryID' => $categoryID,
    'options' => $options,
    'total' => $totalVotes,
    'userVote' => $userVote,
  ];
}
?>

<div class="poll-container">
    <!-- Include poll-location.php at the top -->
    <?php require 'poll-locations.php'; ?>
    
    <!-- TIME SECTION - ALWAYS SHOW -->
    <div class="poll-section">
        <h4>Choose Meeting Time</h4>
        
        <?php if (!empty($timeRows)): ?>
            <!-- Show voting form when there are time options -->
            <form id="time-form">
                <?php foreach($timeRows as $r): ?>
                    <label>
                        <input type="radio" name="timeOption" value="<?= $r['timeOptionID'] ?>" <?= $r['timeOptionID'] == $currentTimeOptionId ? 'checked' : '' ?>>
                        <?php
                            $dt = new DateTime($r['meetingTime']);
                            echo htmlspecialchars($dt->format('j F Y – gA'), ENT_QUOTES);
                        ?>
                    </label>
                <?php endforeach; ?>
                <button type="submit"><?= $currentTimeOptionId ? 'Update Vote' : 'Vote' ?></button>
            </form>
        <?php else: ?>
            <!-- Show message when no time options exist -->
            <p class="text-body">No time options available yet. Add the first one below!</p>
        <?php endif; ?>
        
        <!-- Always show the add time form -->
        <form method="post" class="add-option-form" id="add-time-option-form">
            <input type="hidden" name="add_time_flag" value="1">
            <label class="form-label">Add Time:</label>
            <input type="datetime-local" name="newTimeOption" class="form-control" required>
            <button type="submit" class="btn btn-primary">Add Time Option</button>
        </form>
        
        <?php if (!empty($timeRows)): ?>
            <!-- Show results when there are time options -->
            <div class="poll-results">
                <h6>Time Results:</h6>
                <?php foreach($timeRows as $r): 
                    $pct = $timeTotal ? round(100 * $r['votes'] / $timeTotal) : 0;
                ?>
                    <div>
                        <strong>
                            <?php
                                $dt = new DateTime($r['meetingTime']);
                                echo htmlspecialchars($dt->format('j F Y – gA'), ENT_QUOTES);
                            ?>
                        </strong> (<?= $r['votes'] ?> votes / <?= $pct ?>%)
                    </div>
                    <div class="opt-bar">
                        <div class="fill" style="width:<?= $pct ?>%;"></div>
                    </div>
                <?php endforeach; ?>
                <div><strong>Total time votes: <?= $timeTotal ?></strong></div>
            </div>
        <?php endif; ?>
    </div>

    <!-- CATEGORY SECTIONS -->
    <?php foreach ($categoryData as $cat): ?>
    <div class="poll-section">
        <h4><?= htmlspecialchars($cat['name'], ENT_QUOTES) ?></h4>
        
        <?php if (!empty($cat['options'])): ?>
            <!-- Show voting form when there are options -->
            <form class="poll-form" data-category-id="<?= $cat['categoryID'] ?>">
                <?php foreach ($cat['options'] as $opt): ?>
                    <label>
                        <input type="radio" name="option" value="<?= $opt['optionID'] ?>" <?= $opt['optionID'] == $cat['userVote'] ? 'checked' : '' ?>>
                        <?= htmlspecialchars($opt['text'], ENT_QUOTES) ?>
                    </label>
                <?php endforeach; ?>
                <button type="submit"><?= $cat['userVote'] ? 'Update Vote' : 'Vote' ?></button>
            </form>
        <?php else: ?>
            <!-- Show message when no options exist -->
            <p class="text-body">No options available yet. Add the first one below!</p>
        <?php endif; ?>
        
        <!-- Always show the add option form for each category -->
        <form method="post" class="add-option-form add-category-option-form" data-category-id="<?= $cat['categoryID'] ?>">
            <input type="hidden" name="add_category_flag" value="1">
            <input type="hidden" name="categoryID" value="<?= $cat['categoryID'] ?>">
            <label class="form-label">Add Option:</label>
            <input type="text" name="newCategoryOption" class="form-control" required>
            <button type="submit" class="btn btn-primary">Add Option</button>
        </form>
        
        <?php if (!empty($cat['options'])): ?>
            <!-- Show results when there are options -->
            <div class="poll-results">
                <h6><?= htmlspecialchars($cat['name'], ENT_QUOTES) ?> Results:</h6>
                <?php foreach ($cat['options'] as $opt): 
                    $pct = $cat['total'] ? round(100 * $opt['votes'] / $cat['total']) : 0;
                ?>
                    <div>
                        <strong><?= htmlspecialchars($opt['text'], ENT_QUOTES) ?></strong> 
                        (<?= $opt['votes'] ?> votes / <?= $pct ?>%)
                    </div>
                    <div class="opt-bar">
                        <div class="fill" style="width:<?= $pct ?>%;"></div>
                    </div>
                <?php endforeach; ?>
                <div><strong>Total votes: <?= $cat['total'] ?></strong></div>
            </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <!-- ADD NEW QUESTION SECTION -->
    <div class="poll-section add-question-section">
        <div class="poll-section-header">
            <h4>Add New Question</h4>
        </div>
        <div class="poll-section-content" style="max-height: none; padding: 16px;">
            <button type="button" id="toggle-question-form" class="btn btn-secondary">Add a New Question</button>
            <div id="question-form-container" style="display:none; margin-top:1em;">
                <form method="post" class="add-option-form" id="add-question-form">
                    <input type="hidden" name="add_question_flag" value="1">
                    <label class="form-label">Add New Question:</label>
                    <input type="text" name="newCategoryName" class="form-control" placeholder="Enter question name..." required>
                    <button type="submit" class="btn btn-primary">Add Question</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize collapsible sections function
function initializeCollapsibleSections() {
    const pollSections = document.querySelectorAll('.poll-section');
    
    pollSections.forEach((section, index) => {
        // Skip sections that are already initialized
        if (section.querySelector('.poll-section-header')) {
            return;
        }
        
        // Skip the "Add New Question" section
        if (section.querySelector('#toggle-question-form') || 
            section.classList.contains('add-question-section')) {
            section.classList.add('add-question-section');
            return;
        }
        
        const h4 = section.querySelector('h4');
        if (!h4) return;
        
        // Create header structure
        const header = document.createElement('div');
        header.className = 'poll-section-header';
        header.setAttribute('role', 'button');
        header.setAttribute('tabindex', '0');
        header.setAttribute('aria-expanded', 'false');
        header.setAttribute('aria-controls', `poll-content-${index}`);
        
        // Move h4 into header
        header.appendChild(h4);
        
        // Add vote count indicator if there are votes
        const voteCountElement = getVoteCount(section);
        if (voteCountElement) {
            header.appendChild(voteCountElement);
        }
        
        // Add toggle indicator
        const toggle = document.createElement('span');
        toggle.className = 'poll-section-toggle';
        toggle.innerHTML = '▼';
        toggle.setAttribute('aria-hidden', 'true');
        header.appendChild(toggle);
        
        // Create content wrapper
        const content = document.createElement('div');
        content.className = 'poll-section-content';
        content.id = `poll-content-${index}`;
        
        // Move all content except h4 into content wrapper
        const children = Array.from(section.children);
        children.forEach(child => {
            if (child !== h4) {
                content.appendChild(child);
            }
        });
        
        // Rebuild section structure
        section.innerHTML = '';
        section.appendChild(header);
        section.appendChild(content);
        
        // Add click handlers
        header.addEventListener('click', () => toggleSection(section, header));
        header.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleSection(section, header);
            }
        });
    });
}

function toggleSection(section, header) {
    const isExpanded = section.classList.contains('expanded');
    const content = section.querySelector('.poll-section-content');
    
    if (isExpanded) {
        section.classList.remove('expanded');
        header.setAttribute('aria-expanded', 'false');
        content.style.maxHeight = '0';
    } else {
        section.classList.add('expanded');
        header.setAttribute('aria-expanded', 'true');
        content.style.maxHeight = content.scrollHeight + 'px';
        
        setTimeout(() => {
            if (section.classList.contains('expanded')) {
                content.style.maxHeight = 'none';
            }
        }, 300);
    }
}

function getVoteCount(section) {
    const pollResults = section.querySelector('.poll-results');
    if (!pollResults) return null;
    
    const totalElements = pollResults.querySelectorAll('div');
    let voteCount = null;
    
    totalElements.forEach(el => {
        const text = el.textContent;
        if (text.includes('Total votes:') || text.includes('Total time votes:')) {
            const match = text.match(/(\d+)/);
            if (match) {
                voteCount = parseInt(match[1]);
            }
        }
    });
    
    if (voteCount !== null && voteCount > 0) {
        const countElement = document.createElement('span');
        countElement.className = 'poll-vote-count';
        countElement.textContent = `${voteCount} vote${voteCount !== 1 ? 's' : ''}`;
        return countElement;
    }
    
    return null;
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize collapsible sections
    initializeCollapsibleSections();
    
    // Initialize form handlers
    initializeFormHandlers();

    function initializeFormHandlers() {
        // Toggle new question form
        const toggleBtn = document.getElementById('toggle-question-form');
        const formContainer = document.getElementById('question-form-container');
        
        if (toggleBtn && formContainer) {
            // Remove existing listeners to prevent duplicates
            const newToggleBtn = toggleBtn.cloneNode(true);
            toggleBtn.parentNode.replaceChild(newToggleBtn, toggleBtn);
            
            newToggleBtn.addEventListener('click', function() {
                const isVisible = formContainer.style.display !== 'none';
                formContainer.style.display = isVisible ? 'none' : 'block';
                newToggleBtn.textContent = isVisible ? 'Add a New Question' : 'Cancel';
            });
        }

        // Handle AJAX form submissions for better UX
        const timeForm = document.getElementById('time-form');
        if (timeForm) {
            // Remove existing listeners
            const newTimeForm = timeForm.cloneNode(true);
            timeForm.parentNode.replaceChild(newTimeForm, timeForm);
            
            newTimeForm.addEventListener('submit', function(e) {
                handlePollSubmit(e, 'time');
            });
        }

        // Handle category voting forms
        document.querySelectorAll('.poll-form').forEach(form => {
            // Remove existing listeners
            const newForm = form.cloneNode(true);
            form.parentNode.replaceChild(newForm, form);
            
            newForm.addEventListener('submit', function(e) {
                handlePollSubmit(e, 'category');
            });
        });
    }

    function handlePollSubmit(event, type) {
        event.preventDefault();
        
        const form = event.target;
        const formData = new FormData(form);
        const button = form.querySelector('button[type="submit"]');
        
        // Disable button during submission
        const originalText = button.textContent;
        button.disabled = true;
        button.textContent = 'Voting...';
        
        // Get current URL parameters for AJAX
        const params = new URLSearchParams(window.location.search);
        params.set('ajax_poll', '1');
        
        fetch('discussion.php?' + params.toString(), {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => {
            if (response.ok) {
                return refreshPollPanel();
            }
            throw new Error('Network response was not ok');
        })
        .then(() => {
            const isUpdate = originalText.includes('Update');
            button.textContent = isUpdate ? originalText : originalText.replace('Vote', 'Update Vote');
        })
        .catch(error => {
            console.error('Error submitting vote:', error);
            alert('Error submitting vote. Please try again.');
            button.textContent = originalText;
        })
        .finally(() => {
            button.disabled = false;
        });
    }

    async function refreshPollPanel() {
        try {
            const params = new URLSearchParams(window.location.search);
            params.set('ajax_poll', '1');
            
            const response = await fetch('discussion.php?' + params.toString(), {
                credentials: 'same-origin'
            });
            
            if (response.ok) {
                const html = await response.text();
                const pollPanel = document.querySelector('.poll-panel');
                if (pollPanel) {
                    // Store the current expanded state
                    const expandedSections = [];
                    document.querySelectorAll('.poll-section.expanded').forEach(section => {
                        const h4 = section.querySelector('h4');
                        if (h4) {
                            expandedSections.push(h4.textContent.trim());
                        }
                    });
                    
                    pollPanel.innerHTML = html;
                    
                    // Re-initialize everything after refresh
                    setTimeout(() => {
                        initializeCollapsibleSections();
                        
                        // Restore expanded state
                        expandedSections.forEach(title => {
                            const sections = document.querySelectorAll('.poll-section');
                            sections.forEach(section => {
                                const h4 = section.querySelector('h4');
                                if (h4 && h4.textContent.trim() === title) {
                                    const header = section.querySelector('.poll-section-header');
                                    if (header && !section.classList.contains('expanded')) {
                                        toggleSection(section, header);
                                    }
                                }
                            });
                        });
                        
                        // Re-initialize form handlers
                        initializeFormHandlers();
                    }, 100);
                }
            }
        } catch (error) {
            console.error('Error refreshing poll panel:', error);
        }
    }

    function initializeFormHandlers() {
        // Re-initialize toggle button
        const toggleBtn = document.getElementById('toggle-question-form');
        const formContainer = document.getElementById('question-form-container');
        
        if (toggleBtn && formContainer) {
            toggleBtn.addEventListener('click', function() {
                const isVisible = formContainer.style.display !== 'none';
                formContainer.style.display = isVisible ? 'none' : 'block';
                toggleBtn.textContent = isVisible ? 'Add a New Question' : 'Cancel';
            });
        }

        // Re-initialize time form
        const timeForm = document.getElementById('time-form');
        if (timeForm) {
            timeForm.addEventListener('submit', function(e) {
                handlePollSubmit(e, 'time');
            });
        }

        // Re-initialize category voting forms
        document.querySelectorAll('.poll-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                handlePollSubmit(e, 'category');
            });
        });
    }
});
</script>