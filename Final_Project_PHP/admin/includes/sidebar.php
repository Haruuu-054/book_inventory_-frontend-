<aside class="sidebar">
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <span class="icon">🏠</span>
            <span>Dashboard</span>
        </a>
        
        <a href="books.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'books.php' ? 'active' : ''; ?>">
            <span class="icon">📚</span>
            <span>Books</span>
        </a>
        
        <a href="users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
            <span class="icon">👥</span>
            <span>Users</span>
        </a>
        
        <a href="transactions.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'transactions.php' ? 'active' : ''; ?>">
            <span class="icon">📖</span>
            <span>Transactions</span>
        </a>
        
        <a href="authors.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'authors.php' ? 'active' : ''; ?>">
            <span class="icon">✍️</span>
            <span>Authors</span>
        </a>
        
        <a href="categories.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>">
            <span class="icon">📑</span>
            <span>Categories</span>
        </a>
        
        <a href="publishers.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'publishers.php' ? 'active' : ''; ?>">
            <span class="icon">🏢</span>
            <span>Publishers</span>
        </a>
    </nav>
</aside>