<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar -->
<div class="col-md-3 col-lg-2 sidebar d-md-block collapse" id="sidebarMenu">
    <div class="position-sticky pt-3">
        <!-- Brand Logo & User Info -->
        <div class="sidebar-header text-center p-4" style="background: linear-gradient(135deg, var(--primary-color) 0%, #1a252f 100%);">
            <div class="mb-3">
                <div class="logo-container mb-2">
                    <i class="bi bi-droplet-fill" style="font-size: 2.5rem; color: var(--secondary-color);"></i>
                </div>
                <h5 class="text-white mb-1">Soil Monitor</h5>
                <p class="text-light small opacity-75">Intelligent Soil Analysis</p>
            </div>
            
            <!-- User Profile Card -->
            <div class="user-profile-card p-3 rounded" style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px);">
                <!-- ... user profile code ... -->
            </div>
        </div>

        <!-- Navigation Menu - PERBAIKI LINK DI SINI -->
        <div class="sidebar-menu p-3">
            <ul class="nav flex-column">
                <!-- Dashboard -->
                <li class="nav-item mb-2">
                    <a href="index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                        <div class="d-flex align-items-center">
                            <div class="menu-icon me-3">
                                <i class="bi bi-speedometer2"></i>
                            </div>
                            <div>
                                <span>Dashboard</span>
                                <?php if($current_page == 'index.php'): ?>
                                <div class="active-indicator"></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                </li>
                
                <!-- Devices -->
                <li class="nav-item mb-2">
                    <a href="pages/devices.php" class="nav-link <?php echo $current_page == 'devices.php' ? 'active' : ''; ?>">
                        <div class="d-flex align-items-center">
                            <div class="menu-icon me-3">
                                <i class="bi bi-cpu"></i>
                            </div>
                            <div>
                                <span>Devices</span>
                                <?php 
                                if (file_exists('config/database.php')) {
                                    require_once 'config/database.php';
                                    $database = new Database();
                                    $db = $database->getConnection();
                                    if ($db) {
                                        $query = "SELECT COUNT(*) as count FROM devices WHERE status = 'active'";
                                        $stmt = $db->prepare($query);
                                        $stmt->execute();
                                        $active_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                        echo '<small class="float-end badge bg-success rounded-pill">' . $active_count . '</small>';
                                    }
                                }
                                ?>
                            </div>
                        </div>
                    </a>
                </li>
                
                <!-- Locations - FIXED: Tambahkan 'pages/' -->
                <li class="nav-item mb-2">
                    <a href="locations.php" class="nav-link <?php echo $current_page == 'locations.php' ? 'active' : ''; ?>">
                        <div class="d-flex align-items-center">
                            <div class="menu-icon me-3">
                                <i class="bi bi-geo-alt"></i>
                            </div>
                            <div>
                                <span>Locations</span>
                            </div>
                        </div>
                    </a>
                </li>
                
                <!-- Measurements -->
                <li class="nav-item mb-2">
                    <a href="measurements.php" class="nav-link <?php echo $current_page == 'measurements.php' ? 'active' : ''; ?>">
                        <div class="d-flex align-items-center">
                            <div class="menu-icon me-3">
                                <i class="bi bi-graph-up"></i>
                            </div>
                            <div>
                                <span>Measurements</span>
                                <?php 
                                if (file_exists('config/database.php')) {
                                    require_once 'config/database.php';
                                    $database = new Database();
                                    $db = $database->getConnection();
                                    if ($db) {
                                        $query = "SELECT COUNT(*) as count FROM measurements WHERE DATE(timestamp) = CURDATE()";
                                        $stmt = $db->prepare($query);
                                        $stmt->execute();
                                        $today_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                        echo '<small class="float-end badge bg-info rounded-pill">' . $today_count . '</small>';
                                    }
                                }
                                ?>
                            </div>
                        </div>
                    </a>
                </li>
                
                <!-- Users (Admin only) -->
                <?php if($_SESSION['role'] == 'admin'): ?>
                <li class="nav-item mb-2">
                    <a href="users.php" class="nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                        <div class="d-flex align-items-center">
                            <div class="menu-icon me-3">
                                <i class="bi bi-people"></i>
                            </div>
                            <div>
                                <span>Users</span>
                            </div>
                        </div>
                    </a>
                </li>
                
                <!-- Reports -->
                <li class="nav-item mb-2">
                    <a href="reports.php" class="nav-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                        <div class="d-flex align-items-center">
                            <div class="menu-icon me-3">
                                <i class="bi bi-file-earmark-text"></i>
                            </div>
                            <div>
                                <span>Reports</span>
                            </div>
                        </div>
                    </a>
                </li>
                
                <!-- Alerts -->
                <li class="nav-item mb-2">
                    <a href="alerts.php" class="nav-link <?php echo $current_page == 'alerts.php' ? 'active' : ''; ?>">
                        <div class="d-flex align-items-center">
                            <div class="menu-icon me-3">
                                <i class="bi bi-bell"></i>
                            </div>
                            <div>
                                <span>Alerts</span>
                                <?php 
                                if (file_exists('config/database.php')) {
                                    require_once 'config/database.php';
                                    $database = new Database();
                                    $db = $database->getConnection();
                                    if ($db) {
                                        try {
                                            $query = "SELECT COUNT(*) as count FROM alerts WHERE status = 'unread'";
                                            $stmt = $db->prepare($query);
                                            $stmt->execute();
                                            $alert_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                            if($alert_count > 0) {
                                                echo '<small class="float-end badge bg-danger rounded-pill">' . $alert_count . '</small>';
                                            }
                                        } catch (PDOException $e) {
                                            // Table might not exist
                                            error_log("Alerts table error: " . $e->getMessage());
                                        }
                                    }
                                }
                                ?>
                            </div>
                        </div>
                    </a>
                </li>
                <?php endif; ?>
                
                <!-- Quick Stats -->
                <li class="nav-item mt-4 mb-3">
                    <div class="quick-stats-card p-3 rounded" style="background: rgba(255,255,255,0.05);">
                        <small class="text-light opacity-75 d-block mb-2">System Status</small>
                        <div class="row text-center g-2">
                            <div class="col-6">
                                <div class="p-2 rounded" style="background: rgba(52, 152, 219, 0.2);">
                                    <small class="d-block text-light opacity-75">Devices</small>
                                    <span class="text-white fw-bold">4</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded" style="background: rgba(46, 204, 113, 0.2);">
                                    <small class="d-block text-light opacity-75">Active</small>
                                    <span class="text-white fw-bold">3</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded" style="background: rgba(155, 89, 182, 0.2);">
                                    <small class="d-block text-light opacity-75">Locations</small>
                                    <span class="text-white fw-bold">3</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded" style="background: rgba(241, 196, 15, 0.2);">
                                    <small class="d-block text-light opacity-75">Today</small>
                                    <span class="text-white fw-bold" id="todayCount">0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </li>
                
                <!-- Logout Button -->
                <li class="nav-item mt-4">
                    <a href="logout.php" class="nav-link text-danger logout-btn">
                        <div class="d-flex align-items-center">
                            <div class="menu-icon me-3">
                                <i class="bi bi-box-arrow-right"></i>
                            </div>
                            <div>
                                <span>Logout</span>
                            </div>
                        </div>
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Footer -->
        <div class="sidebar-footer p-3 text-center border-top border-dark mt-3">
            <small class="text-light opacity-50">
                <div class="mb-1">v1.0.0</div>
                <div><?php echo date('Y'); ?> © Soil Monitor</div>
            </small>
        </div>
    </div>
</div>

<!-- Mobile Toggle Button -->
<button class="btn btn-primary d-md-none position-fixed" 
        style="top: 10px; left: 10px; z-index: 1040;" 
        type="button" 
        data-bs-toggle="collapse" 
        data-bs-target="#sidebarMenu">
    <i class="bi bi-list"></i>
</button>

<script>
// Update today's count
document.addEventListener('DOMContentLoaded', function() {
    fetch('api/get-sidebar-stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.today_measurements !== undefined) {
                document.getElementById('todayCount').textContent = data.today_measurements;
            }
        })
        .catch(error => console.error('Error loading stats:', error));
});
</script>   