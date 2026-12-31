/* Campus Lost-and-Found Portal — Client-side Enhancements */
document.addEventListener('DOMContentLoaded', () => {
  // Image preview for item reports & ownership claim proofs
  document.querySelectorAll('[data-preview-target]').forEach((input) => {
    input.addEventListener('change', () => {
      const targetId = input.getAttribute('data-preview-target');
      const img = document.getElementById(targetId);
      const placeholder = document.getElementById(targetId + '_placeholder');
      if (!img || !input.files || !input.files[0]) {
        return;
      }
      const file = input.files[0];
      if (!file.type.startsWith('image/')) {
        return;
      }
      const reader = new FileReader();
      reader.onload = (e) => {
        img.src = e.target.result;
        img.classList.remove('d-none');
        if (placeholder) placeholder.classList.add('d-none');
      };
      reader.readAsDataURL(file);
    });
  });

  // Confirm dialogs for destructive actions
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (e) => {
      const msg = el.getAttribute('data-confirm') || 'Are you sure you want to continue?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Auto-dismiss non-danger flash alerts after 5.5s
  document.querySelectorAll('.clf-flash-auto').forEach((alert) => {
    setTimeout(() => {
      alert.classList.remove('show');
      setTimeout(() => alert.remove(), 250);
    }, 5500);
  });

  // Toggle registration number required hint based on role on Register page
  const roleSelect = document.getElementById('register_role');
  const regReqBadge = document.getElementById('reg_required_star');
  const regInput = document.getElementById('register_reg_number');
  if (roleSelect && regInput) {
    const syncRoleUI = () => {
      const isStudent = roleSelect.value === 'student';
      regInput.required = isStudent;
      if (regReqBadge) {
        regReqBadge.classList.toggle('d-none', !isStudent);
      }
      regInput.placeholder = isStudent
        ? 'e.g., 2022/ICTS/162'
        : 'Staff ID (optional)';
    };
    roleSelect.addEventListener('change', syncRoleUI);
    syncRoleUI();
  }

  // Type toggle visual highlight on report_item.php
  document.querySelectorAll('input[name="type"]').forEach((radio) => {
    radio.addEventListener('change', () => {
      const dateLabel = document.getElementById('item_date_label');
      const notesHint = document.getElementById('private_notes_hint');
      if (dateLabel) {
        dateLabel.textContent = radio.value === 'Found' ? 'Date Found *' : 'Date Lost *';
      }
      if (notesHint) {
        notesHint.textContent = radio.value === 'Found'
          ? 'Hidden from public! Enter secret details (e.g., lock screen, card name, coins inside) so the Admin can verify real owners.'
          : 'Hidden from public! Enter private proof details (e.g., serial number, hidden mark) to help Admin verify ownership.';
      }
    });
  });

  // Copy-to-clipboard buttons (e.g., demo credentials)
  document.querySelectorAll('[data-copy-text]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const text = btn.getAttribute('data-copy-text') || '';
      if (navigator.clipboard && text) {
        navigator.clipboard.writeText(text).then(() => {
          const original = btn.innerHTML;
          btn.innerHTML = '<i class="bi bi-check2"></i>';
          setTimeout(() => { btn.innerHTML = original; }, 1200);
        });
      }
    });
  });
});
