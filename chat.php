<?php
session_start();
include 'config/db.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    echo "<div class='alert alert-warning text-center m-4'>Please <a href='login.php'>login</a>.</div>";
    include 'includes/footer.php';
    exit;
}

$userId = $_SESSION['user_id'];

// Get user role
$stmt = $conn->prepare("SELECT role FROM users WHERE id=?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$isAdmin = ($user['role'] === 'admin');
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card shadow-lg border-0">
        <div class="card-header bg-primary text-white">
          <h4 class="mb-0">
            <?php echo $isAdmin ? "Admin Chat (All Users)" : "Your Chat with Admin"; ?>
          </h4>
        </div>
        <div class="card-body" id="chat-box" style="height:400px; overflow-y:auto;"></div>
        <div class="card-footer">
            <form id="chat-form">
                <div class="input-group">
                    <textarea class="form-control" id="message" rows="1" placeholder="Type your message..." required></textarea>
                    <button type="submit" class="btn btn-primary">Send</button>
                </div>
            </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
let isAdmin = <?php echo $isAdmin ? 'true' : 'false'; ?>;

// Fetch chat messages every 2 seconds
function loadMessages() {
    $.get("load_messages.php", {admin: isAdmin}, function(data) {
        $("#chat-box").html(data);
        $("#chat-box").scrollTop($("#chat-box")[0].scrollHeight);
    });
}
setInterval(loadMessages, 2000);
loadMessages();

// Send message
$("#chat-form").submit(function(e){
    e.preventDefault();
    let msg = $("#message").val();
    $.post("send_message.php", {message: msg}, function(){
        $("#message").val('');
        loadMessages();
    });
});
</script>
<?php include 'includes/footer.php'; ?>
