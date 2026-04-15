<?php
$topbar_avatar = null;
if (isset($_SESSION['user_id']) && isset($conn)) {
  try {
    $avatar_stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
    $avatar_stmt->execute([$_SESSION['user_id']]);
    $topbar_avatar = $avatar_stmt->fetchColumn();
  } catch (PDOException $e) {
    // Silently fail to keep the topbar rendering
  }
}
$avatar_path = !empty($topbar_avatar) ? '../uploads/avatars/' . $topbar_avatar : '../assets/avatars/face-1.jpg';
?>
<nav class="topnav navbar navbar-light">
  <button type="button" class="navbar-toggler text-muted mt-2 p-0 mr-3 collapseSidebar">
    <i class="fe fe-menu navbar-toggler-icon"></i>
  </button>
  <form class="form-inline mr-auto searchform text-muted">
    <input class="form-control mr-sm-2 bg-transparent border-0 pl-4 text-muted" type="search"
      placeholder="Type something..." aria-label="Search">
  </form>
  <ul class="nav">
    <li class="nav-item">
      <a class="nav-link text-muted my-2" href="#" id="modeSwitcher" data-mode="light">
        <i class="fe fe-sun fe-16"></i>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link text-muted my-2" href="index-2.html#" data-toggle="modal" data-target=".modal-shortcut">
        <span class="fe fe-grid fe-16"></span>
      </a>
    </li>
    <li class="nav-item nav-notif">
      <a class="nav-link text-muted my-2" href="index-2.html#" data-toggle="modal" data-target=".modal-notif">
        <span class="fe fe-bell fe-16"></span>
        <span class="dot dot-md bg-success"></span>
      </a>
    </li>
    <li class="nav-item dropdown">
      <a class="nav-link dropdown-toggle text-muted pr-0" href="#" id="navbarDropdownMenuLink" role="button"
        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        <span class="avatar avatar-sm mt-2">
          <img src="<?= $avatar_path ?>" alt="..." class="avatar-img rounded-circle">
        </span>
        <span class="ml-2 d-none d-lg-inline">
          <?php
          echo isset($_SESSION['fullname']) ? htmlspecialchars(strtoupper($_SESSION['fullname'])) : 'Guest';
          ?>
          (<?php
          echo isset($_SESSION['role']) ? htmlspecialchars(strtoupper($_SESSION['role'])) : '';
          ?>)
        </span>
      </a>

      <div class="dropdown-menu dropdown-menu-right shadow-lg border-0" aria-labelledby="navbarDropdownMenuLink"
        style="z-index: 2000; min-width: 180px;">
        <a class="dropdown-item py-2" href="profile.php"><i class="fe fe-user fe-12 mr-2"></i> Profile</a>
        <a class="dropdown-item py-2" href="profile.php"><i class="fe fe-settings fe-12 mr-2"></i> Settings</a>
        <a class="dropdown-item py-2" href="#"><i class="fe fe-activity fe-12 mr-2"></i> Activities</a>
        <div class="dropdown-divider"></div>
        <a class="dropdown-item text-danger py-2" href="../auth/logout.php"><i class="fe fe-log-out fe-12 mr-2"></i>
          Logout</a>
      </div>
    </li>
  </ul>
</nav>

<div class="modal fade modal-notif modal-slide" tabindex="-1" role="dialog" aria-labelledby="defaultModalLabel"
  aria-hidden="true">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="defaultModalLabel">Notifications</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="list-group list-group-flush my-n3" id="notificationList">
          <!-- Notifications will be loaded here -->
          <div class="text-center p-3">Loading...</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-block" onclick="markAllRead()">Clear All</button>
      </div>
    </div>
  </div>
</div>

<script>
  function fetchNotifications() {
    fetch('../api/notifications.php')
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          // Update Badge
          let badge = document.querySelector('.nav-notif .dot');
          if (data.unread_count > 0) {
            badge.style.display = 'block';
          } else {
            badge.style.display = 'none';
          }

          // Update List
          let list = document.getElementById('notificationList');
          list.innerHTML = '';
          if (data.notifications.length === 0) {
            list.innerHTML = '<div class="text-center p-3 text-muted">No new notifications</div>';
          } else {
            data.notifications.forEach(notif => {
              let timeStr = 'N/A';
              if (notif.created_at) {
                let date = new Date(notif.created_at.replace(' ', 'T'));
                timeStr = date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
              }
              let bgClass = (notif.is_read == 0) ? 'bg-light' : 'bg-transparent';

              let item = `
                            <div class="list-group-item ${bgClass} p-3" style="cursor: pointer;" onclick="markRead(${notif.id}, '${notif.link}')">
                                <div class="row align-items-center">
                                    <div class="col">
                                        <small><strong>${notif.title}</strong></small>
                                        <div class="my-0 text-muted small">${notif.message}</div>
                                        <small class="badge badge-light text-muted mt-1">${timeStr}</small>
                                    </div>
                                </div>
                            </div>
                        `;
              let div = document.createElement('div');
              div.innerHTML = item;
              list.appendChild(div.firstElementChild);
            });
          }
        }
      })
      .catch(err => {
        console.error(err);
        document.getElementById('notificationList').innerHTML = '<div class="text-center p-3 text-danger">Error loading notifications</div>';
      });
  }

  function markRead(id, link) {
    let formData = new FormData();
    formData.append('id', id);
    fetch('../api/notifications.php', { method: 'POST', body: formData })
      .then(() => {
        if (link && link !== '#' && link !== 'null') window.location.href = link;
        fetchNotifications();
      });
  }

  function markAllRead() {
    let formData = new FormData();
    formData.append('mark_all', 1);
    fetch('../api/notifications.php', { method: 'POST', body: formData })
      .then(() => fetchNotifications());
  }

  setInterval(fetchNotifications, 5000); // Poll every 5s
  document.addEventListener('DOMContentLoaded', fetchNotifications);
</script>