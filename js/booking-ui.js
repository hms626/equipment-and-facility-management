// Lightweight booking UI helpers: modal open/close and print
;(function(){
  const modalId = 'booking-detail-modal';
  function ensureModal(){
    let modal = document.getElementById(modalId);
    return modal;
  }
  function openBookingModal(url){
    const modal = ensureModal();
    if(!modal) return;
    const iframe = modal.querySelector('iframe');
    if (iframe){
      iframe.setAttribute('src', url);
      iframe.onload = function(){
        // try to set a white background within
        try { iframe.contentWindow.document.body.style.background = '#fff'; } catch(e){}
      };
    }
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
  }
  function closeBookingModal(){
    const modal = ensureModal();
    if(!modal) return;
    const iframe = modal.querySelector('iframe');
    if (iframe) iframe.setAttribute('src','about:blank');
    modal.classList.add('hidden');
    document.body.style.overflow = '';
  }
  function printBookingModal(){
    const modal = ensureModal();
    if(!modal) return;
    const iframe = modal.querySelector('iframe');
    if (iframe && iframe.contentWindow){
      try { iframe.contentWindow.focus(); iframe.contentWindow.print(); } catch(e){}
    }
  }
  // expose globals
  window.openBookingModal = openBookingModal;
  window.closeBookingModal = closeBookingModal;
  window.printBookingModal = printBookingModal;
})();


