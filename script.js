function updateTime() {
  var now = new Date();
  var hours = now.getHours();
  var minutes = now.getMinutes();
  var ampm = hours >= 12 ? 'PM' : 'AM';
  hours = hours % 12;
  if (hours === 0) hours = 12;
  if (minutes < 10) minutes = '0' + minutes;
  var timeString = hours + ':' + minutes + ' ' + ampm;
  var timeEl = document.getElementById('status-time');
  if (timeEl) timeEl.textContent = timeString;
}
updateTime();
setInterval(updateTime, 30000);

function setupToggles() {
  var toggles = document.querySelectorAll('.toggle');
  for (var i = 0; i < toggles.length; i++) {
    toggles[i].addEventListener('click', function () {
      this.classList.toggle('active');
      showToast('Setting updated!');
    });
  }
}

function showToast(message) {
  var toast = document.getElementById('toast');
  if (!toast) return;
  toast.textContent = message;
  toast.classList.add('show');
  setTimeout(function () {
    toast.classList.remove('show');
  }, 2000);
}

function setupSearch() {
  var searchInput = document.getElementById('search-input');
  if (!searchInput) return;
  searchInput.addEventListener('input', function () {
    var query = this.value.toLowerCase();
    var items = document.querySelectorAll('.contact-item, .chat-item');
    for (var i = 0; i < items.length; i++) {
      var name = items[i].querySelector('.contact-name, .chat-name');
      if (name) {
        var text = name.textContent.toLowerCase();
        if (text.indexOf(query) !== -1) {
          items[i].style.display = 'flex';
        } else {
          items[i].style.display = 'none';
        }
      }
    }
  });
}

function setupTabs() {
  var tabs = document.querySelectorAll('.tab');
  for (var i = 0; i < tabs.length; i++) {
    tabs[i].addEventListener('click', function () {
      var tabId = this.getAttribute('data-tab');
      // Remove active from all tabs
      var allTabs = document.querySelectorAll('.tab');
      for (var j = 0; j < allTabs.length; j++) {
        allTabs[j].classList.remove('active');
      }
      this.classList.add('active');
      // Hide all tab content
      var allContent = document.querySelectorAll('.tab-content');
      for (var k = 0; k < allContent.length; k++) {
        allContent[k].classList.remove('active');
      }
      // Show selected tab content
      var target = document.getElementById(tabId);
      if (target) target.classList.add('active');
    });
  }
}

function setupLogin() {
  var loginForm = document.getElementById('login-form');
  if (!loginForm) return;
  loginForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var username = document.getElementById('username').value;
    var password = document.getElementById('password').value;
    if (username && password) {
      showToast('Logging in...');
      setTimeout(function () {
        window.location.href = 'inbox.html';
      }, 1000);
    } else {
      showToast('Please fill in all fields');
    }
  });
}

function setupContactClicks() {
  var contacts = document.querySelectorAll('.contact-item');
  for (var i = 0; i < contacts.length; i++) {
    contacts[i].addEventListener('click', function () {
      var name = this.querySelector('.contact-name');
      if (name) {
        var isScammer = this.classList.contains('scammer');
        if (isScammer) {
          showToast(' Warning: Potential scammer!');
        } else {
          showToast('Opening chat with ' + name.textContent);
        }
      }
    });
  }
}

function setupChatClicks() {
  var chats = document.querySelectorAll('.chat-item');
  for (var i = 0; i < chats.length; i++) {
    chats[i].addEventListener('click', function () {
      var name = this.querySelector('.chat-name');
      if (name) {
        var isSpam = this.classList.contains('spam');
        if (isSpam) {
          showToast('⚠️ This message is flagged as SPAM');
        } else {
          showToast('Opening chat with ' + name.textContent);
        }
      }
    });
  }
}

function setupLogout() {
  var logoutBtn = document.getElementById('logout-btn');
  if (!logoutBtn) return;
  logoutBtn.addEventListener('click', function () {
    showToast('Logging out...');
    setTimeout(function () {
      window.location.href = 'login.html';
    }, 1000);
  });
}

function setupProfileEdit() {
  var editBtn = document.getElementById('edit-profile-btn');
  if (!editBtn) return;
  editBtn.addEventListener('click', function () {
    showToast('Profile editor coming soon!');
  });
}

window.addEventListener('DOMContentLoaded', function () {
  setupToggles();
  setupSearch();
  setupTabs();
  setupLogin();
  setupContactClicks();
  setupChatClicks();
  setupLogout();
  setupProfileEdit();
});
