<?php
session_start();
// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'header.php'; // Header Include
include '../db.php';  // Database Connection

// =========================================================
// 1. HELPER FUNCTIONS
// =========================================================

// Fetch Setting Value
function getSet($conn, $key) {
    $stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $res = $stmt->get_result();
    return ($res->num_rows > 0) ? $res->fetch_assoc()['setting_value'] : '';
}

// NEW: Delete Old File from Server
function deleteOldFile($dbPath) {
    if (!empty($dbPath)) {
        // DB stores "uploads/...", we need "../uploads/..." relative to admin
        $filePath = "../" . $dbPath; 
        if (file_exists($filePath) && !is_dir($filePath)) {
            unlink($filePath); 
        }
    }
}

// Handle Upload with Custom Naming
function handleUpload($fileArray, $subFolder, $prefix) {
    if (!isset($fileArray['name']) || $fileArray['name'] == '') {
        return ['status' => false, 'error' => 'No file selected'];
    }
    
    $folder = "../uploads/" . $subFolder . "/";
    if (!is_dir($folder)) mkdir($folder, 0777, true);
    
    $ext = strtolower(pathinfo($fileArray["name"], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'webm'];
    
    if(!in_array($ext, $allowed)) {
        return ['status' => false, 'error' => 'Invalid File Type'];
    }
    
    // Format: manya-rajoriya-[Folder Name]-[Unique Number].[Ext]
    $uniqueNum = time() . rand(100, 999);
    $newName = "manya-rajoriya-" . $subFolder . "-" . $uniqueNum . "." . $ext;
    
    $target = $folder . $newName;
    $dbPath = "uploads/" . $subFolder . "/" . $newName; 

    if (move_uploaded_file($fileArray["tmp_name"], $target)) {
        return ['status' => true, 'path' => $dbPath];
    }
    return ['status' => false, 'error' => 'Upload failed'];
}

function redirect($msg, $url) {
    echo "<script>alert('$msg'); window.location.href='$url';</script>"; exit();
}

// =========================================================
// 2. BACKEND ACTIONS
// =========================================================

// Update Text Settings
if (isset($_POST['update_text'])) {
    foreach ($_POST as $key => $value) {
        if ($key != 'update_text') {
            $k = $conn->real_escape_string($key);
            $v = $conn->real_escape_string($value);
            $conn->query("INSERT INTO site_settings (setting_key, setting_value) VALUES ('$k', '$v') ON DUPLICATE KEY UPDATE setting_value='$v'");
        }
    }
    // Smart redirect based on known fields
    $anchor = ""; // Default
    if(isset($_POST['about_focus_title'])) $anchor = "#focus";
    if(isset($_POST['about_bio_title'])) $anchor = "#bio";
    if(isset($_POST['about_port_title'])) $anchor = "#portfolio";
    
    redirect("Content Updated!", "about.php" . $anchor);
}

// Upload Images (Settings) with Cleanup
if (isset($_POST['upload_image'])) {
    $key = $_POST['setting_key'];
    $upload = handleUpload($_FILES['image_file'], 'about_images', $key);
    
    if($upload['status']) {
        // 1. Delete Old File
        $oldPath = getSet($conn, $key);
        deleteOldFile($oldPath);

        // 2. Update DB
        $path = $upload['path'];
        $conn->query("INSERT INTO site_settings (setting_key, setting_value) VALUES ('$key', '$path') ON DUPLICATE KEY UPDATE setting_value='$path'");
        
        // Determine Anchor
        $anchor = "#hero";
        if($key == 'about_bio_img') $anchor = "#bio";
        if(strpos($key, 'about_port') !== false) $anchor = "#portfolio";

        redirect("Image Updated!", "about.php" . $anchor);
    } else {
        redirect("Error: " . $upload['error'], "about.php");
    }
}

// Module Logic (Add/Edit)
if(isset($_POST['save_module'])){
    $table = $conn->real_escape_string($_POST['table']);
    $fields = $_POST;
    unset($fields['save_module'], $fields['table'], $fields['edit_id']);
    
    if(!empty($_POST['edit_id'])){
        // Update
        $id = intval($_POST['edit_id']);
        $set = [];
        foreach($fields as $k=>$v) { $set[] = "$k='".$conn->real_escape_string($v)."'"; }
        $sql = "UPDATE $table SET ".implode(', ', $set)." WHERE id=$id";
    } else {
        // Insert
        $cols = implode(", ", array_keys($fields));
        $vals = implode("', '", array_map([$conn, 'real_escape_string'], array_values($fields)));
        $sql = "INSERT INTO $table ($cols) VALUES ('$vals')";
    }
    
    // Determine Anchor
    $anchor = "#hero";
    if($table == 'focus_cards') $anchor = "#focus";
    if($table == 'about_skills' || $table == 'open_for') $anchor = "#bio";
    if($table == 'milestones') $anchor = "#portfolio";

    if($conn->query($sql)){
        redirect("Saved Successfully!", "about.php" . $anchor); 
    } else {
        echo "Error: " . $conn->error;
    }
}

// Delete Logic (With Cleanup Check)
if(isset($_GET['delete']) && isset($_GET['table'])){
    $id = intval($_GET['delete']);
    $table = $conn->real_escape_string($_GET['table']);
    
    // Determine anchor
    $anchor = "";
    if($table == 'focus_cards') $anchor = "#focus";
    if($table == 'about_skills') $anchor = "#bio";
    if($table == 'milestones') $anchor = "#portfolio";

    // Check if table has image column to clean up (Generic check)
    $cols = $conn->query("SHOW COLUMNS FROM $table LIKE 'image_path'");
    if($cols->num_rows > 0) {
        $row = $conn->query("SELECT image_path FROM $table WHERE id=$id")->fetch_assoc();
        if($row) deleteOldFile($row['image_path']);
    }

    $conn->query("DELETE FROM $table WHERE id=$id");
    redirect("Item Deleted!", "about.php" . $anchor);
}

// Fetch Edit Data
$editData = []; $editTable = "";
if(isset($_GET['edit'])){
    $id = intval($_GET['edit']);
    $editTable = $_GET['table'];
    $res = $conn->query("SELECT * FROM $editTable WHERE id=$id");
    if($res) $editData = $res->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>About Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        /* ADMIN STYLES */
        html { scroll-behavior: smooth; }
        body { margin: 0; background: #f4f6f9; font-family: 'Poppins', sans-serif; color: #333; }
        .admin-wrapper { padding: 30px; max-width: 1400px; margin: 0 auto; display: grid; grid-template-columns: 260px 1fr; gap: 30px; }
        
        /* Sidebar */
        .admin-sidebar { background: #fff; padding: 25px; border-radius: 12px; position: sticky; top: 20px; height: fit-content; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .sidebar-link { display: block; padding: 12px 15px; margin-bottom: 8px; color: #555; text-decoration: none; border-radius: 8px; font-weight: 500; font-size: 14px; transition: 0.3s; }
        .sidebar-link:hover, .sidebar-link.active { background: #8E2DE2; color: #fff; padding-left: 20px; }
        .sidebar-link i { margin-right: 10px; width: 20px; text-align: center; }

        /* Cards */
        .admin-card { background: #fff; border-radius: 12px; padding: 30px; margin-bottom: 30px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); scroll-margin-top: 20px; }
        .card-header { border-bottom: 1px solid #eee; padding-bottom: 15px; margin-bottom: 25px; }
        .card-title { margin: 0; font-size: 18px; font-weight: 600; color: #333; }
        
        /* Edit Mode Highlight */
        .edit-active { border: 2px solid #f39c12; background: #fffdf9; position: relative; }
        .edit-active::before { content: 'EDIT MODE'; position: absolute; top: 0; right: 0; background: #f39c12; color: #fff; font-size: 10px; padding: 3px 8px; border-bottom-left-radius: 5px; }

        /* Forms */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-size: 12px; font-weight: 600; color: #666; margin-bottom: 8px; text-transform: uppercase; }
        input, textarea, select, input[type="file"] { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 13px; box-sizing: border-box; background: #fafafa; }
        input:focus { border-color: #8E2DE2; outline: none; background: #fff; }
        textarea { resize: vertical; min-height: 80px; }

        /* Buttons */
        .btn { padding: 12px 25px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; color: #fff; transition: 0.3s; text-decoration: none; display: inline-block; font-size: 13px; text-align: center; }
        .btn-primary { background: #8E2DE2; width: 100%; }
        .btn-add { background: #27ae60; }
        .btn-update { background: #f39c12; }
        .btn-cancel { background: #95a5a6; }
        
        .btn-act { width: 32px; height: 32px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; color: #fff; text-decoration: none; font-size: 12px; margin-left: 5px; }
        .view { background: #f1c40f; } .edit { background: #3498db; } .del { background: #e74c3c; }

        /* List Items */
        .data-list { margin-top: 20px; display: flex; flex-direction: column; gap: 10px; max-height: 400px; overflow-y: auto; }
        .data-row { display: flex; justify-content: space-between; align-items: center; padding: 15px; background: #f9f9f9; border-radius: 8px; border-left: 4px solid #ddd; }
        .data-row:hover { background: #fff; border-left-color: #8E2DE2; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .data-info { font-size: 13px; }
        .data-info b { display: block; margin-bottom: 2px; }

        /* Small Image Previews */
        .upload-preview { height: 60px; display: block; margin-bottom: 10px; border-radius: 4px; border: 1px solid #ddd; cursor: pointer; transition: 0.3s; }
        .upload-preview:hover { opacity: 0.8; }

        /* LIGHTBOX STYLES */
        .lightbox-modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.95); justify-content: center; align-items: center; flex-direction: column; }
        .lightbox-content { max-width: 90%; max-height: 85vh; border-radius: 5px; box-shadow: 0 0 25px rgba(255,255,255,0.1); }
        .lightbox-close { position: absolute; top: 20px; right: 35px; color: #fff; font-size: 40px; font-weight: bold; cursor: pointer; }

        @media(max-width: 900px) { .admin-wrapper { grid-template-columns: 1fr; } .grid-2, .grid-3 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div id="imgLightbox" class="lightbox-modal">
    <span class="lightbox-close" onclick="closeLightbox()">&times;</span>
    <img id="lightboxImg" class="lightbox-content">
</div>

<div class="admin-wrapper">
    
    <div class="admin-sidebar">
        <h3>MANYA ADMIN</h3>
        <a href="#hero" class="sidebar-link"><i class="fa-solid fa-home"></i> Hero Section</a>
        <a href="#focus" class="sidebar-link"><i class="fa-solid fa-layer-group"></i> Artistic Focus</a>
        <a href="#bio" class="sidebar-link"><i class="fa-solid fa-user"></i> Bio & Skills</a>
        <a href="#portfolio" class="sidebar-link"><i class="fa-solid fa-briefcase"></i> Portfolio</a>
        
    </div>

    <div class="admin-content">

        <div class="admin-card" id="hero">
            <div class="card-header"><h3 class="card-title">1. About Hero Section</h3></div>
            
            <div class="grid-2">
                <div>
                    <form method="post">
                        <input type="hidden" name="update_text" value="1">
                        <div class="form-group"><label>Badge (Small Text)</label><input type="text" name="about_hero_badge" value="<?= getSet($conn, 'about_hero_badge') ?>"></div>
                        <div class="form-group"><label>Hero Title</label><input type="text" name="about_hero_title" value="<?= htmlspecialchars(getSet($conn, 'about_hero_title')) ?>"></div>
                        <div class="form-group"><label>Hero Description</label><textarea name="about_hero_desc" rows="4"><?= getSet($conn, 'about_hero_desc') ?></textarea></div>
                        <button type="submit" class="btn btn-primary">Update Text</button>
                    </form>
                </div>

                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <div style="border:1px dashed #ccc; padding:15px; border-radius:8px; background: #fafafa;">
                        <label>Front Image</label>
                        <?php $fImg = getSet($conn, 'about_hero_img_front'); ?>
                        <img src="../<?= $fImg ?>" class="upload-preview" onclick="viewImage('../<?= $fImg ?>')">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="upload_image" value="1"><input type="hidden" name="setting_key" value="about_hero_img_front">
                            <input type="file" name="image_file" required style="margin-bottom:10px;">
                            <button class="btn btn-add" style="width:100%; font-size:11px;">Update Front Img</button>
                        </form>
                    </div>
                    <div style="border:1px dashed #ccc; padding:15px; border-radius:8px; background: #fafafa;">
                        <label>Back Image (Background)</label>
                        <?php $bImg = getSet($conn, 'about_hero_img_back'); ?>
                        <img src="../<?= $bImg ?>" class="upload-preview" onclick="viewImage('../<?= $bImg ?>')">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="upload_image" value="1"><input type="hidden" name="setting_key" value="about_hero_img_back">
                            <input type="file" name="image_file" required style="margin-bottom:10px;">
                            <button class="btn btn-add" style="width:100%; font-size:11px;">Update Back Img</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="admin-card <?php echo ($editTable == 'focus_cards') ? 'edit-active' : ''; ?>" id="focus">
            <div class="card-header"><h3 class="card-title">2. Artistic Focus</h3></div>
            
            <form method="post" style="border-bottom: 1px solid #eee; padding-bottom: 20px; margin-bottom: 20px;">
                <input type="hidden" name="update_text" value="1">
                <div class="grid-3">
                    <div class="form-group"><label>Badge</label><input type="text" name="about_focus_badge" value="<?= getSet($conn, 'about_focus_badge') ?>"></div>
                    <div class="form-group"><label>Title</label><input type="text" name="about_focus_title" value="<?= htmlspecialchars(getSet($conn, 'about_focus_title')) ?>"></div>
                    <div class="form-group"><label>Description</label><input type="text" name="about_focus_desc" value="<?= getSet($conn, 'about_focus_desc') ?>"></div>
                </div>
                <button class="btn btn-primary" style="width: auto;">Update Heading</button>
            </form>

            <h4 style="color:#8E2DE2; margin-top:0;">Focus Cards (Modules)</h4>
            <form method="post" style="background: #fafafa; padding: 15px; border-radius: 8px;">
                <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="focus_cards">
                <input type="hidden" name="edit_id" value="<?= ($editTable=='focus_cards') ? $editData['id'] : '' ?>">
                
                <div class="grid-2">
                    <div class="form-group"><label>Icon Class (e.g. fa-solid fa-heart)</label><input type="text" name="icon" value="<?= ($editTable=='focus_cards') ? $editData['icon'] : '' ?>" required></div>
                    <div class="form-group"><label>Title</label><input type="text" name="title" value="<?= ($editTable=='focus_cards') ? $editData['title'] : '' ?>" required></div>
                </div>
                <div class="form-group"><label>Description</label><textarea name="description" rows="2" required><?= ($editTable=='focus_cards') ? $editData['description'] : '' ?></textarea></div>
                <div class="form-group"><label>Link (Optional)</label><input type="text" name="link" value="<?= ($editTable=='focus_cards') ? $editData['link'] : '' ?>"></div>
                
                <button type="submit" class="btn <?= ($editTable=='focus_cards')?'btn-update':'btn-add' ?>"><?= ($editTable=='focus_cards')?'Update Card':'Add Card' ?></button>
                <?php if($editTable=='focus_cards'): ?><a href="about.php#focus" class="btn btn-cancel">Cancel</a><?php endif; ?>
            </form>

            <div class="data-list">
                <?php $res = $conn->query("SELECT * FROM focus_cards"); while($row=$res->fetch_assoc()){ ?>
                    <div class="data-row">
                        <div class="data-info">
                            <i class="<?= $row['icon'] ?>" style="color:#8E2DE2; margin-right:10px;"></i> 
                            <b><?= $row['title'] ?></b>
                            <span style="color:#666; font-size:12px;"><?= $row['description'] ?></span>
                        </div>
                        <div>
                            <a href="?edit=<?= $row['id'] ?>&table=focus_cards#focus" class="btn-act edit"><i class="fa-solid fa-pen"></i></a>
                            <a href="?delete=<?= $row['id'] ?>&table=focus_cards" class="btn-act del" onclick="return confirm('Delete?')"><i class="fa-solid fa-trash"></i></a>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div class="admin-card <?php echo ($editTable == 'about_skills' || $editTable == 'open_for') ? 'edit-active' : ''; ?>" id="bio">
            <div class="card-header"><h3 class="card-title">3. Bio & Skills</h3></div>
            
            <div class="grid-2">
                <div>
                    <div style="border:1px dashed #ccc; padding:15px; border-radius:8px; background: #fafafa; margin-bottom:20px;">
                        <label>Bio Image</label>
                        <?php $bioImg = getSet($conn, 'about_bio_img'); ?>
                        <img src="../<?= $bioImg ?>" class="upload-preview" style="height:100px;" onclick="viewImage('../<?= $bioImg ?>')">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="upload_image" value="1"><input type="hidden" name="setting_key" value="about_bio_img">
                            <input type="file" name="image_file" required style="margin-bottom:10px;">
                            <button class="btn btn-add" style="width:100%; font-size:11px;">Update Bio Image</button>
                        </form>
                    </div>

                    <form method="post">
                        <input type="hidden" name="update_text" value="1">
                        <div class="form-group"><label>Badge</label><input type="text" name="about_bio_badge" value="<?= getSet($conn, 'about_bio_badge') ?>"></div>
                        <div class="form-group"><label>Title</label><input type="text" name="about_bio_title" value="<?= htmlspecialchars(getSet($conn, 'about_bio_title')) ?>"></div>
                        <div class="form-group"><label>Paragraph 1</label><textarea name="about_bio_desc1" rows="3"><?= getSet($conn, 'about_bio_desc1') ?></textarea></div>
                        <div class="form-group"><label>Paragraph 2</label><textarea name="about_bio_desc2" rows="3"><?= getSet($conn, 'about_bio_desc2') ?></textarea></div>
                        <button type="submit" class="btn btn-primary">Save Bio Text</button>
                    </form>
                </div>

                <div style="border-left: 1px solid #eee; padding-left: 20px;">
                    
                    <h4 style="color:#8E2DE2; margin-top:0;">Skills</h4>
                    <form method="post" class="grid-2">
                        <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="about_skills">
                        <input type="hidden" name="edit_id" value="<?= ($editTable=='about_skills') ? $editData['id'] : '' ?>">
                        <div class="form-group"><label>Skill Name</label><input type="text" name="skill_name" value="<?= ($editTable=='about_skills') ? $editData['skill_name'] : '' ?>" required></div>
                        <div class="form-group"><label>%</label><input type="number" name="percentage" value="<?= ($editTable=='about_skills') ? $editData['percentage'] : '' ?>" required></div>
                        <div class="form-group" style="grid-column: span 2;">
                            <button type="submit" class="btn <?= ($editTable=='about_skills')?'btn-update':'btn-add' ?>" style="width:100%"><?= ($editTable=='about_skills')?'Update':'Add Skill' ?></button>
                            <?php if($editTable=='about_skills'): ?><a href="about.php#bio" class="btn btn-cancel" style="width:100%; margin-top:5px; box-sizing:border-box;">Cancel</a><?php endif; ?>
                        </div>
                    </form>
                    
                    <div class="data-list" style="max-height: 200px; margin-bottom: 30px;">
                         <?php $res = $conn->query("SELECT * FROM about_skills"); while($row=$res->fetch_assoc()){ ?>
                            <div class="data-row" style="padding:10px;">
                                <div class="data-info"><?= $row['skill_name'] ?> (<?= $row['percentage'] ?>%)</div>
                                <div>
                                    <a href="?edit=<?= $row['id'] ?>&table=about_skills#bio" style="color:#3498db; margin-right:5px;"><i class="fa-solid fa-pen"></i></a>
                                    <a href="?delete=<?= $row['id'] ?>&table=about_skills" style="color:#e74c3c;" onclick="return confirm('Delete?')"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </div>
                        <?php } ?>
                    </div>

                    <h4 style="color:#8E2DE2;">'Open For' List</h4>
                    
                    <form method="post" style="display:flex; gap:10px; flex-wrap:wrap;">
                        <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="open_for">
                        <input type="hidden" name="edit_id" value="<?= ($editTable=='open_for') ? $editData['id'] : '' ?>">
                        
                        <div style="flex-grow:1;">
                            <input type="text" name="text" placeholder="Item Name" value="<?= ($editTable=='open_for') ? $editData['text'] : '' ?>" required>
                        </div>
                        
                        <button type="submit" class="btn <?= ($editTable=='open_for')?'btn-update':'btn-add' ?>" style="padding: 10px 15px;">
                            <?= ($editTable=='open_for')?'Update':'Add' ?>
                        </button>
                        
                        <?php if($editTable=='open_for'): ?>
                            <a href="about.php#bio" class="btn btn-cancel" style="padding: 10px 15px;">Cancel</a>
                        <?php endif; ?>
                    </form>

                    <div class="data-list" style="max-height: 150px;">
                         <?php $res = $conn->query("SELECT * FROM open_for"); while($row=$res->fetch_assoc()){ ?>
                            <div class="data-row" style="padding:10px;">
                                <div class="data-info"><i class="fa-solid fa-check" style="color:green; font-size:10px;"></i> <?= $row['text'] ?></div>
                                <div>
                                    <a href="?edit=<?= $row['id'] ?>&table=open_for#bio" style="color:#3498db; margin-right:5px;"><i class="fa-solid fa-pen"></i></a>
                                    <a href="?delete=<?= $row['id'] ?>&table=open_for" style="color:#e74c3c;" onclick="return confirm('Delete?')"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </div>
                        <?php } ?>
                    </div>

                </div>
            </div>
        </div>

        <div class="admin-card <?php echo ($editTable == 'milestones') ? 'edit-active' : ''; ?>" id="portfolio">
            <div class="card-header"><h3 class="card-title">4. Portfolio Images & Milestones</h3></div>
            
            <form method="post" style="margin-bottom:20px;">
                <input type="hidden" name="update_text" value="1">
                <div class="grid-3">
                    <div class="form-group"><label>Badge</label><input type="text" name="about_port_badge" value="<?= getSet($conn, 'about_port_badge') ?>"></div>
                    <div class="form-group"><label>Title</label><input type="text" name="about_port_title" value="<?= htmlspecialchars(getSet($conn, 'about_port_title')) ?>"></div>
                    <div class="form-group"><label>Desc</label><input type="text" name="about_port_desc" value="<?= getSet($conn, 'about_port_desc') ?>"></div>
                </div>
                <button class="btn btn-primary" style="width:auto;">Update Text</button>
            </form>

            <hr style="margin: 20px 0; border:0; border-top:1px solid #eee;">

            <div class="grid-2">
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                    <div style="grid-column: span 2; border:1px dashed #ccc; padding:10px; border-radius:8px;">
                        <label>Main Large Image</label>
                        <?php $mImg = getSet($conn, 'about_port_main_img'); ?>
                        <img src="../<?= $mImg ?>" class="upload-preview" style="height:120px;" onclick="viewImage('../<?= $mImg ?>')">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="upload_image" value="1"><input type="hidden" name="setting_key" value="about_port_main_img">
                            <input type="file" name="image_file"><button class="btn btn-add" style="margin-top:5px; font-size:11px;">Update</button>
                        </form>
                    </div>
                    <div style="border:1px dashed #ccc; padding:10px; border-radius:8px;">
                        <label>Grid Img 1</label>
                        <?php $g1 = getSet($conn, 'about_port_grid1'); ?>
                        <img src="../<?= $g1 ?>" class="upload-preview" style="height:60px;" onclick="viewImage('../<?= $g1 ?>')">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="upload_image" value="1"><input type="hidden" name="setting_key" value="about_port_grid1">
                            <input type="file" name="image_file"><button class="btn btn-add" style="margin-top:5px; font-size:11px;">Update</button>
                        </form>
                    </div>
                    <div style="border:1px dashed #ccc; padding:10px; border-radius:8px;">
                        <label>Grid Img 2</label>
                        <?php $g2 = getSet($conn, 'about_port_grid2'); ?>
                        <img src="../<?= $g2 ?>" class="upload-preview" style="height:60px;" onclick="viewImage('../<?= $g2 ?>')">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="upload_image" value="1"><input type="hidden" name="setting_key" value="about_port_grid2">
                            <input type="file" name="image_file"><button class="btn btn-add" style="margin-top:5px; font-size:11px;">Update</button>
                        </form>
                    </div>
                    <div style="border:1px dashed #ccc; padding:10px; border-radius:8px;">
                        <label>Grid Img 3</label>
                        <?php $g3 = getSet($conn, 'about_port_grid3'); ?>
                        <img src="../<?= $g3 ?>" class="upload-preview" style="height:60px;" onclick="viewImage('../<?= $g3 ?>')">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="upload_image" value="1"><input type="hidden" name="setting_key" value="about_port_grid3">
                            <input type="file" name="image_file"><button class="btn btn-add" style="margin-top:5px; font-size:11px;">Update</button>
                        </form>
                    </div>
                </div>

                <div style="border-left:1px solid #eee; padding-left:20px;">
                    <h4 style="color:#8E2DE2; margin-top:0;">Milestones</h4>
                    <form method="post">
                        <input type="hidden" name="save_module" value="1"><input type="hidden" name="table" value="milestones">
                        <input type="hidden" name="edit_id" value="<?= ($editTable=='milestones') ? $editData['id'] : '' ?>">
                        <div class="form-group"><label>Icon</label><input type="text" name="icon" placeholder="e.g. fa-solid fa-award" value="<?= ($editTable=='milestones') ? $editData['icon'] : '' ?>" required></div>
                        <div class="form-group"><label>Text</label><input type="text" name="text" placeholder="e.g. 50+ Videos" value="<?= ($editTable=='milestones') ? $editData['text'] : '' ?>" required></div>
                        <button type="submit" class="btn <?= ($editTable=='milestones')?'btn-update':'btn-add' ?>" style="width:100%"><?= ($editTable=='milestones')?'Update':'Add Milestone' ?></button>
                        <?php if($editTable=='milestones'): ?><a href="about.php#portfolio" class="btn btn-cancel" style="width:100%; margin-top:5px; box-sizing:border-box;">Cancel</a><?php endif; ?>
                    </form>

                    <div class="data-list">
                        <?php $res = $conn->query("SELECT * FROM milestones"); while($row=$res->fetch_assoc()){ ?>
                            <div class="data-row">
                                <div class="data-info">
                                    <i class="<?= $row['icon'] ?>" style="color:#8E2DE2; width:20px; text-align:center;"></i> <?= $row['text'] ?>
                                </div>
                                <div>
                                    <a href="?edit=<?= $row['id'] ?>&table=milestones#portfolio" class="btn-act edit"><i class="fa-solid fa-pen"></i></a>
                                    <a href="?delete=<?= $row['id'] ?>&table=milestones" class="btn-act del" onclick="return confirm('Delete?')"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
// LIGHTBOX LOGIC
function viewImage(src) {
    var modal = document.getElementById('imgLightbox');
    var img = document.getElementById('lightboxImg');
    modal.style.display = "flex";
    img.src = src;
}

function closeLightbox() {
    document.getElementById('imgLightbox').style.display = "none";
}

// Close on outside click
window.onclick = function(event) {
    var modal = document.getElementById('imgLightbox');
    if (event.target == modal) {
        closeLightbox();
    }
}
</script>

</body>
</html>