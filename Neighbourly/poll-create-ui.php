<?php
$userID = intval($_SESSION['user_id'] ?? 0);
$suburbID = intval($_GET['suburb'] ?? 0);
$host = "talsprddb02.int.its.rmit.edu.au";
$db = "COSC3046_2502_G11";
$user = "COSC3046_2502_G11";
$password = "4YE1GS9QXhIR";
$pdo = new PDO("mysql:host=$host; dbname=$db; charset=utf8mb4", $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);
if (!$userID || !$suburbID) exit;
$stmt = $pdo->prepare("
    SELECT pollID
    FROM polls
    WHERE active = 1 AND suburbID = :suburb
    ORDER BY create_time DESC
    LIMIT 1
");
$stmt->execute(['suburb' => $suburbID]);
$poll = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<?php if (!$poll): ?>
<div class="card text-center">
    <div class="card-content">
        <h2 class="text-section">No Active Poll</h2>
        <p class="text-body">There's no poll available for this community yet.</p>
        <button id="openPollModal" class="btn btn-primary">
            + Create New Poll
        </button>
    </div>
</div>

<!-- Modal -->
<div id="pollModal" class="poll-modal hidden">
    <div class="poll-modal-content card">
        <div class="poll-modal-header card-header">
            <h3 class="text-section">Create New Poll</h3>
            <span class="poll-modal-close" id="closePollModal">&times;</span>
        </div>
        <div class="card-content">
            <form id="pollCreateForm">
                <input type="hidden" name="suburbID" value="<?= $suburbID ?>">
                
                <div class="form-group">
                    <label class="form-label" for="votesDueDate">Voting Deadline</label>
                    <input type="date" name="votesDueDate" id="votesDueDate" class="form-control" required>
                </div>
                
                <div class="form-actions">
                    <button type="button" id="cancelPoll" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Poll</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Minimal styling - using style2.css classes -->
<style>
/* Modal specific styles only */
.poll-modal {
    display: none;
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(2px);
}

.poll-modal.show {
    display: flex;
    align-items: center;
    justify-content: center;
}

.poll-modal-content {
    width: 90%;
    max-width: 400px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
}

.poll-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.poll-modal-close {
    color: #666;
    font-size: 24px;
    cursor: pointer;
    line-height: 1;
    padding: 4px;
    border-radius: var(--radius-sm);
    transition: background-color var(--transition-base);
}

.poll-modal-close:hover {
    background: var(--light-bg);
}

.form-actions {
    display: flex;
    gap: var(--spacing-sm);
    justify-content: flex-end;
    margin-top: var(--spacing-lg);
}

/* Mobile responsive */
@media (max-width: 768px) {
    .poll-modal-content {
        width: 95%;
        margin: var(--spacing-lg);
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .form-actions .btn {
        width: 100%;
    }
}

/* Hidden utility */
.hidden {
    display: none;
}
</style>

<!-- Modal Script - enhanced -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('pollModal');
    const openBtn = document.getElementById('openPollModal');
    const closeBtn = document.getElementById('closePollModal');
    const cancelBtn = document.getElementById('cancelPoll');
    const form = document.getElementById('pollCreateForm');
    
    function openModal() {
        modal.classList.remove('hidden');
        modal.classList.add('show');
        // Set default date to tomorrow
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 7); // Default to 1 week from now
        document.getElementById('votesDueDate').value = tomorrow.toISOString().split('T')[0];
    }
    
    function closeModal() {
        modal.classList.remove('show');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 150);
    }
    
    openBtn.addEventListener('click', openModal);
    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);
    
    // Close on backdrop click
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal();
        }
    });
    
    // Close on escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.classList.contains('show')) {
            closeModal();
        }
    });
    
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const submitBtn = form.querySelector('.btn-primary');
        const originalText = submitBtn.textContent;
        
        // Disable form during submission
        submitBtn.disabled = true;
        submitBtn.textContent = 'Creating...';
        
        try {
            const formData = new FormData(form);
            const response = await fetch('poll-create-submit.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                closeModal();
                // Refresh the page to show the new poll
                window.location.reload();
            } else {
                alert(result.message || 'Poll creation failed. Please try again.');
            }
        } catch (error) {
            console.error('Error creating poll:', error);
            alert('An error occurred. Please try again.');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    });
});
</script>
<?php endif; ?>