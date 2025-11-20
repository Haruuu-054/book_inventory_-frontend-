<header class="header">
    <div class="header-content">
        <div class="logo">
            <h2>📚 MSEUF Library</h2>
        </div>
        <div class="header-right">
            <span class="user-name">
                <?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?>
            </span>
            <span class="user-role">(<?php echo htmlspecialchars($_SESSION['role']); ?>)</span>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</header>