

// Start a conversation with the seller 
async function messageseller(productId) {
  const res  = await fetch('api/messages.php', {
    method: 'POST', credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ start_conversation: true, product_id: productId })
  });
  const data = await res.json();
  if (data.error === 'not_logged_in') { window.location.href = 'Sign_Up.html'; return; }
  if (data.success) {
    window.location.href = `inbox.html?conversation_id=${data.conversation_id}`;
  } else {
    alert(data.error || 'Could not start conversation.');
  }
}

//  Show make-offer modal 
function makeOffer(productId, listedPrice, productTitle) {
  // Remove any existing modal
  document.getElementById('offer-modal')?.remove();

  const modal = document.createElement('div');
  modal.id    = 'offer-modal';
  modal.style.cssText = `
    position:fixed;top:0;left:0;width:100%;height:100%;
    background:rgba(0,0,0,0.7);z-index:9999;
    display:flex;align-items:center;justify-content:center;padding:16px;`;

  modal.innerHTML = `
    <div style="background:#1a1a1a;border-radius:12px;padding:28px;width:100%;
                max-width:420px;border:1px solid #2a2a2a;">
      <h3 style="color:#BBDA52;margin-bottom:4px;">Make an Offer</h3>
      <p style="color:#888;font-size:13px;margin-bottom:20px;">${productTitle}</p>

      <div style="margin-bottom:14px;">
        <label style="display:block;color:#aaa;font-size:13px;margin-bottom:6px;">
          Listed price: <strong style="color:#fff;">R ${parseFloat(listedPrice).toFixed(2)}</strong>
        </label>
        <label style="display:block;color:#aaa;font-size:13px;margin-bottom:6px;">Your offer (R) *</label>
        <input type="number" id="offer-price" min="1" step="0.01"
               placeholder="e.g. 150.00"
               style="width:100%;padding:10px;background:#2a2a2a;border:1px solid #444;
                      border-radius:6px;color:#fff;font-size:14px;box-sizing:border-box;">
      </div>
      <div style="margin-bottom:16px;">
        <label style="display:block;color:#aaa;font-size:13px;margin-bottom:6px;">
          Message to seller (optional)
        </label>
        <textarea id="offer-msg" rows="2"
                  placeholder="e.g. Would you take R150 for this?"
                  style="width:100%;padding:10px;background:#2a2a2a;border:1px solid #444;
                         border-radius:6px;color:#fff;font-family:inherit;
                         font-size:13px;box-sizing:border-box;resize:vertical;"></textarea>
      </div>
      <div id="offer-feedback" style="display:none;padding:8px 12px;border-radius:5px;
                                       margin-bottom:12px;font-size:13px;"></div>
      <div style="display:flex;gap:10px;">
        <button onclick="submitOffer(${productId})"
                style="flex:1;padding:11px;background:#BBDA52;color:#222;font-weight:700;
                       border:none;border-radius:6px;cursor:pointer;font-size:14px;">
          Send Offer
        </button>
        <button onclick="document.getElementById('offer-modal').remove()"
                style="padding:11px 18px;background:#333;color:#ccc;border:none;
                       border-radius:6px;cursor:pointer;font-size:14px;">
          Cancel
        </button>
      </div>
    </div>`;

  document.body.appendChild(modal);
  modal.addEventListener('click', e => { if (e.target === modal) modal.remove(); });
  document.getElementById('offer-price').focus();
}

async function submitOffer(productId) {
  const price    = parseFloat(document.getElementById('offer-price').value);
  const message  = document.getElementById('offer-msg').value.trim();
  const feedback = document.getElementById('offer-feedback');

  if (!price || price <= 0) {
    feedback.textContent  = 'Please enter a valid offer price.';
    feedback.style.cssText = 'display:block;background:#4d1e1e;color:#e6a8a8;padding:8px 12px;border-radius:5px;margin-bottom:12px;font-size:13px;';
    return;
  }

  const res  = await fetch('api/offers.php', {
    method: 'POST', credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'make_offer', product_id: productId,
                           offered_price: price, message })
  });
  const data = await res.json();

  if (data.error === 'not_logged_in') { window.location.href = 'Sign_Up.html'; return; }

  if (data.success) {
    feedback.textContent  = '✓ Offer sent! Check My Offers for updates.';
    feedback.style.cssText = 'display:block;background:#1e4d2b;color:#6fcf6f;padding:8px 12px;border-radius:5px;margin-bottom:12px;font-size:13px;';
    setTimeout(() => document.getElementById('offer-modal')?.remove(), 2000);
  } else {
    feedback.textContent  = data.error || 'Could not send offer.';
    feedback.style.cssText = 'display:block;background:#4d1e1e;color:#e6a8a8;padding:8px 12px;border-radius:5px;margin-bottom:12px;font-size:13px;';
  }
}
