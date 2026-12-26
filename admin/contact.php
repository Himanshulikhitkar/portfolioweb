<?php 
session_start();
// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'header.php'; // Header Include
include '../db.php'; 

// --- 1. ACTION: DELETE MESSAGE ---
if (isset($_GET['delete_msg'])) {
    $id = intval($_GET['delete_msg']);
    $conn->query("DELETE FROM contact_messages WHERE id=$id");
    echo "<script>window.location.href='contact.php?status=deleted';</script>";
    exit();
}

// --- 2. ACTION: UPDATE SETTINGS ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_settings'])) {
    // Sanitize Inputs
    $ph = $conn->real_escape_string($_POST['phone']); 
    $ph_l = $conn->real_escape_string($_POST['phone_label']);
    $em = $conn->real_escape_string($_POST['email']); 
    $em_l = $conn->real_escape_string($_POST['email_label']);
    $ad = $conn->real_escape_string($_POST['address']); 
    $ad_l = $conn->real_escape_string($_POST['address_label']);
    $map = $conn->real_escape_string($_POST['map_url']);
    
    // Socials
    $ig = $conn->real_escape_string($_POST['instagram']); 
    $yt = $conn->real_escape_string($_POST['youtube']);
    $fb = $conn->real_escape_string($_POST['facebook']); 
    $ln = $conn->real_escape_string($_POST['linkedin']);
    $wa = $conn->real_escape_string($_POST['whatsapp']);

    // Upsert Logic
    $sql = "INSERT INTO contact_settings (id, phone, phone_label, email, email_label, address, address_label, map_url, instagram, youtube, facebook, linkedin, whatsapp) 
            VALUES (1, '$ph', '$ph_l', '$em', '$em_l', '$ad', '$ad_l', '$map', '$ig', '$yt', '$fb', '$ln', '$wa')
            ON DUPLICATE KEY UPDATE 
            phone='$ph', phone_label='$ph_l', 
            email='$em', email_label='$em_l', 
            address='$ad', address_label='$ad_l', 
            map_url='$map', instagram='$ig', youtube='$yt', facebook='$fb', linkedin='$ln', whatsapp='$wa'";
            
    if($conn->query($sql)) {
        echo "<script>window.location.href='contact.php?status=success#settings';</script>";
        exit();
    } else {
        echo "Error: " . $conn->error;
    }
}

// --- 3. FETCH DATA ---
$msgs_result = $conn->query("SELECT * FROM contact_messages ORDER BY id DESC");

$res = $conn->query("SELECT * FROM contact_settings WHERE id=1");
$settings = ($res->num_rows > 0) ? $res->fetch_assoc() : [
    'phone'=>'', 'phone_label'=>'', 'email'=>'', 'email_label'=>'', 
    'address'=>'', 'address_label'=>'', 'map_url'=>'', 
    'instagram'=>'', 'youtube'=>'', 'facebook'=>'', 'linkedin'=>'', 'whatsapp'=>''
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Manager</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        /* ADMIN STYLES */
        html { scroll-behavior: smooth; }
        body { margin: 0; background: #f4f6f9; font-family: 'Poppins', sans-serif; color: #333; }
        .admin-wrapper { padding: 30px; max-width: 1400px; margin: 0 auto; display: grid; grid-template-columns: 260px 1fr; gap: 30px; }
        
        /* Sidebar */
        .admin-sidebar { background: #fff; padding: 25px; border-radius: 12px; position: sticky; top: 20px; height: fit-content; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .admin-sidebar h3 { color: #8E2DE2; margin-top: 0; font-size: 18px; border-bottom: 2px solid #f0f0f0; padding-bottom: 15px; margin-bottom: 20px; }
        .sidebar-link { display: block; padding: 12px 15px; margin-bottom: 8px; color: #555; text-decoration: none; border-radius: 8px; font-weight: 500; font-size: 14px; transition: 0.3s; }
        .sidebar-link:hover, .sidebar-link.active { background: #8E2DE2; color: #fff; padding-left: 20px; }
        .sidebar-link i { margin-right: 10px; width: 20px; text-align: center; }

        /* Cards */
        .admin-card { background: #fff; border-radius: 12px; padding: 30px; margin-bottom: 30px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); scroll-margin-top: 20px; }
        .card-header { border-bottom: 1px solid #eee; padding-bottom: 15px; margin-bottom: 25px; }
        .card-title { margin: 0; font-size: 18px; font-weight: 600; color: #333; }
        
        /* Forms */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-size: 12px; font-weight: 600; color: #666; margin-bottom: 8px; text-transform: uppercase; }
        input, textarea, select { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 13px; box-sizing: border-box; background: #fafafa; }
        input:focus { border-color: #8E2DE2; outline: none; background: #fff; }
        
        /* Buttons */
        .btn { padding: 12px 25px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; color: #fff; transition: 0.3s; text-decoration: none; display: inline-block; font-size: 13px; text-align: center; }
        .btn-primary { background: #8E2DE2; width: 100%; }
        
        /* Table Styles */
        .msg-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .msg-table th { text-align: left; padding: 15px; background: #f9f9f9; font-size: 12px; text-transform: uppercase; color: #666; border-bottom: 2px solid #eee; }
        .msg-table td { padding: 15px; border-bottom: 1px solid #eee; font-size: 13px; color: #444; vertical-align: top; }
        .msg-table tr:hover td { background: #fdfdfd; }
        
        .date-badge { background: #e3f2fd; color: #1565c0; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; }
        .sender-name { font-weight: 600; color: #333; display: block; margin-bottom: 2px; }
        .sender-email { font-size: 11px; color: #888; }
        
        .msg-subject { font-weight: 600; color: #8E2DE2; display: block; margin-bottom: 5px; }
        .msg-body { color: #555; line-height: 1.5; font-size: 13px; }
        
        .btn-del { color: #e74c3c; background: #fff5f5; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 11px; font-weight: 600; transition:0.2s; border: 1px solid #fcebeb; display:inline-block; margin-top:5px; }
        .btn-del:hover { background: #e74c3c; color: #fff; border-color: #e74c3c; }
        
        /* NEW GMAIL BUTTON STYLE */
        .btn-gmail { color: #c0392b; background: #fdedec; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 11px; font-weight: 600; transition:0.2s; border: 1px solid #fadbd8; display:inline-block; margin-right:5px; }
        .btn-gmail:hover { background: #c0392b; color: #fff; }

        @media(max-width: 900px) { .admin-wrapper { grid-template-columns: 1fr; } .grid-2 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="admin-wrapper">
    
    <div class="admin-sidebar">
        <h3>MANYA ADMIN</h3>
        <a href="#enquiries" class="sidebar-link"><i class="fa-solid fa-inbox"></i> Enquiries</a>
        <a href="#settings" class="sidebar-link"><i class="fa-solid fa-sliders"></i> Contact Settings</a>
        
    </div>

    <div class="admin-content">

        <div class="admin-card" id="enquiries">
            <div class="card-header"><h3 class="card-title">Incoming Messages</h3></div>
            
            <div style="overflow-x:auto;">
                <table class="msg-table">
                    <thead>
                        <tr>
                            <th width="15%">Date</th>
                            <th width="20%">Sender</th>
                            <th width="50%">Message</th>
                            <th width="15%">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($msgs_result->num_rows > 0): ?>
                            <?php while($row = $msgs_result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span class="date-badge"><?php echo date('d M Y', strtotime($row['created_at'])); ?></span>
                                    <div style="font-size:11px; color:#999; margin-top:4px;"><?php echo date('h:i A', strtotime($row['created_at'])); ?></div>
                                </td>
                                <td>
                                    <span class="sender-name"><?php echo htmlspecialchars($row['name']); ?></span>
                                    <span class="sender-email"><?php echo htmlspecialchars($row['email']); ?></span>
                                </td>
                                <td>
                                    <span class="msg-subject"><?php echo htmlspecialchars($row['subject']); ?></span>
                                    <div class="msg-body"><?php echo nl2br(htmlspecialchars($row['message'])); ?></div>
                                </td>
                                <td>
                                    <?php 
                                        $gmail_link = "https://mail.google.com/mail/?view=cm&fs=1&to=" . htmlspecialchars($row['email']) . "&su=Re: " . htmlspecialchars($row['subject']);
                                    ?>
                                    <a href="<?php echo $gmail_link; ?>" target="_blank" class="btn-gmail">
                                        <i class="fa-brands fa-google"></i> Reply
                                    </a>
                                    
                                    <a href="?delete_msg=<?php echo $row['id']; ?>" class="btn-del" onclick="return confirm('Permanently delete this message?')"><i class="fa-solid fa-trash"></i> Delete</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center; padding:30px; color:#999;">No messages received yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="admin-card" id="settings">
            <div class="card-header"><h3 class="card-title">Contact Information & Socials</h3></div>
            
            <form method="POST">
                <input type="hidden" name="update_settings" value="1">
                
                <h4 style="color:#8E2DE2; margin-top:0;">Contact Details</h4>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($settings['phone']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Label (e.g. Management)</label>
                        <input type="text" name="phone_label" value="<?php echo htmlspecialchars($settings['phone_label']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="text" name="email" value="<?php echo htmlspecialchars($settings['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email Label</label>
                        <input type="text" name="email_label" value="<?php echo htmlspecialchars($settings['email_label']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Studio Address</label>
                        <input type="text" name="address" value="<?php echo htmlspecialchars($settings['address']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Address Label</label>
                        <input type="text" name="address_label" value="<?php echo htmlspecialchars($settings['address_label']); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Google Map Embed Link (Only 'src' URL)</label>
                    <input type="text" name="map_url" value="<?php echo htmlspecialchars($settings['map_url']); ?>">
                </div>

                <h4 style="color:#8E2DE2; margin-top:30px; border-top:1px solid #eee; padding-top:20px;">Social Media Links</h4>
                <div class="grid-2">
                    <div class="form-group"><label>Instagram</label><input type="text" name="instagram" value="<?php echo htmlspecialchars($settings['instagram']); ?>"></div>
                    <div class="form-group"><label>YouTube</label><input type="text" name="youtube" value="<?php echo htmlspecialchars($settings['youtube']); ?>"></div>
                    <div class="form-group"><label>Facebook</label><input type="text" name="facebook" value="<?php echo htmlspecialchars($settings['facebook']); ?>"></div>
                    <div class="form-group"><label>WhatsApp (Number only)</label><input type="text" name="whatsapp" value="<?php echo htmlspecialchars($settings['whatsapp']); ?>"></div>
                    <div class="form-group">
                        <label><i class="fa-brands fa-linkedin"></i> LinkedIn Link</label>
                        <input type="text" name="linkedin" value="<?php echo htmlspecialchars($settings['linkedin']); ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="margin-top:15px;">Save Settings</button>
            </form>
        </div>

    </div>
</div>

<script>
    // SweetAlert popups for feedback
    <?php if(isset($_GET['status']) && $_GET['status'] == 'success'): ?>
        Swal.fire({ icon: 'success', title: 'Saved!', text:'Contact details updated successfully.', timer: 1500, showConfirmButton: false });
    <?php endif; ?>
    <?php if(isset($_GET['status']) && $_GET['status'] == 'deleted'): ?>
        Swal.fire({ icon: 'success', title: 'Deleted!', text:'Message removed permanently.', timer: 1500, showConfirmButton: false });
    <?php endif; ?>
</script>

</body>
</html>