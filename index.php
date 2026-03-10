<?php
session_start();

// Načtení dat ze souboru profile.json
$json_file = 'profile.json';
if (!file_exists($json_file)) {
    file_put_contents($json_file, json_encode(['name' => 'John Doe', 'skills' => [], 'interests' => [], 'projects' => []]));
}
$json_data = file_get_contents($json_file);
$profile = json_decode($json_data, true);

// Zpracování akcí (POST -> Redirect -> Get)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';
    $message = "";
    $messageType = "error";

    if ($action === 'add') {
        $new_interest = trim($_POST['new_interest'] ?? '');
        if (empty($new_interest)) {
            $message = "Pole nesmí být prázdné.";
        } else {
            $interests = $profile['interests'] ?? [];
            $exists = false;
            foreach ($interests as $interest) {
                if (mb_strtolower($interest) === mb_strtolower($new_interest)) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {
                $message = "Tento zájem už existuje.";
            } else {
                $profile['interests'][] = $new_interest;
                if (file_put_contents($json_file, json_encode($profile, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
                    $message = "Zájem byl úspěšně přidán.";
                    $messageType = "success";
                } else {
                    $message = "Chyba při ukládání.";
                }
            }
        }
    } elseif ($action === 'delete') {
        $index = $_POST['index'] ?? -1;
        if (isset($profile['interests'][$index])) {
            unset($profile['interests'][$index]);
            $profile['interests'] = array_values($profile['interests']);
            if (file_put_contents($json_file, json_encode($profile, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
                $message = "Zájem byl odstraněn.";
                $messageType = "success";
            } else {
                $message = "Chyba při mazání.";
            }
        }
    } elseif ($action === 'edit') {
        $index = $_POST['index'] ?? -1;
        $updated_interest = trim($_POST['updated_interest'] ?? '');
        
        if (empty($updated_interest)) {
            $message = "Pole nesmí být prázdné.";
        } elseif (isset($profile['interests'][$index])) {
            $interests = $profile['interests'];
            $exists = false;
            foreach ($interests as $idx => $interest) {
                if ($idx != $index && mb_strtolower($interest) === mb_strtolower($updated_interest)) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {
                $message = "Tento zájem už existuje.";
            } else {
                $profile['interests'][$index] = $updated_interest;
                if (file_put_contents($json_file, json_encode($profile, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
                    $message = "Zájem byl upraven.";
                    $messageType = "success";
                } else {
                    $message = "Chyba při ukládání.";
                }
            }
        }
    }

    if ($message) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $messageType;
    }
    
    header("Location: index.php");
    exit;
}

// Načtení zprávy ze session
$flashMessage = $_SESSION['flash_message'] ?? "";
$flashType = $_SESSION['flash_type'] ?? "";
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

// Aktuální index pro editaci (z GET parametru)
$editIndex = isset($_GET['edit']) ? (int)$_GET['edit'] : -1;

// Základní proměnné s ošetřením proti XSS
$name = htmlspecialchars($profile['name'] ?? 'Jméno nenalezeno');
$skills = $profile['skills'] ?? [];
$interests = $profile['interests'] ?? [];
$projects = $profile['projects'] ?? [];
?>
<!DOCTYPE html>
<html lang="cs">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $name; ?> | IT Profil</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <div class="glass-bg"></div>

    <main class="container">
        <header class="profile-header">
            <div class="avatar-container">
                <img src="avatar.png" alt="Profile" id="profile-img">
            </div>
            <h1><?php echo $name; ?></h1>
            <p class="subtitle">IT Student & Developer</p>
        </header>

        <section class="content-grid">
            <div class="card skills-card">
                <h2><span class="icon">🚀</span> Dovednosti</h2>
                <ul id="skills">
                    <?php foreach ($skills as $skill): ?>
                        <li><?php echo htmlspecialchars($skill); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="card interests-card">
                <h2><span class="icon">🎨</span> Zájmy</h2>
                
                <?php if ($flashMessage): ?>
                    <div class="message <?php echo $flashType; ?>">
                        <?php echo htmlspecialchars($flashMessage); ?>
                    </div>
                <?php endif; ?>

                <ul class="interests-list">
                    <?php foreach ($interests as $index => $interest): ?>
                        <li class="interest-item">
                            <?php if ($editIndex === $index): ?>
                                <form method="POST" class="edit-form">
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="index" value="<?php echo $index; ?>">
                                    <input type="text" name="updated_interest" value="<?php echo htmlspecialchars($interest); ?>" required autofocus>
                                    <div class="edit-buttons">
                                        <button type="submit" class="btn-save">Uložit</button>
                                        <a href="index.php" class="btn-cancel">Zrušit</a>
                                    </div>
                                </form>
                            <?php else: ?>
                                <span class="interest-text"><?php echo htmlspecialchars($interest); ?></span>
                                <div class="interest-actions">
                                    <a href="?edit=<?php echo $index; ?>" class="btn-edit">Upravit</a>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="index" value="<?php echo $index; ?>">
                                        <button type="submit" class="btn-delete" onclick="return confirm('Opravdu smazat?')">Smazat</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <form method="POST" class="add-interest-form">
                    <input type="hidden" name="action" value="add">
                    <input type="text" name="new_interest" placeholder="Nový zájem..." required>
                    <button type="submit">Přidat zájem</button>
                </form>
            </div>
        </section>

        <?php if (!empty($projects)): ?>
        <section class="projects-section">
            <h2><span class="icon">💻</span> Projekty</h2>
            <div id="projects" class="projects-grid">
                <?php foreach ($projects as $project): ?>
                    <div class="project-card">
                        <h3><?php echo htmlspecialchars($project['title']); ?></h3>
                        <p><?php echo htmlspecialchars($project['description']); ?></p>
                        <span class="tech-tag"><?php echo htmlspecialchars($project['tech']); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

    </main>
</body>

</html>
