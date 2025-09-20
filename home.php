<?php
// connect to db
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/path_helpers.php';
?>

<!DOCTYPE html>
<html>

<head>
  <title>FEU Roosevelt Marikina</title>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="format-detection" content="telephone=no">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="author" content="">
  <meta name="keywords" content="">
  <meta name="description" content="">

  <link rel="stylesheet" type="text/css" href="css/bootstrap.min.css">
  <link rel="stylesheet" type="text/css" href="css/vendor.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.css" />
  <link rel="stylesheet" type="text/css" href="style.css">
  <script>
  // Enhanced modal HTML with FEU Roosevelt theme
  document.addEventListener('DOMContentLoaded', function(){
    if(!document.getElementById('eventModalBackdrop')){
      const div = document.createElement('div');
      div.id = 'eventModalBackdrop';
      div.className = 'event-modal-backdrop';
      div.innerHTML = `
        <div class="event-modal">
          <div class="modal-header">
            <div class="modal-header-content">
              <h4 class="modal-title" id="evTitle">Event Details</h4>
              <button class="modal-close" onclick="closeEventModal()" aria-label="Close">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <line x1="18" y1="6" x2="6" y2="18"></line>
                  <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
              </button>
            </div>
          </div>
          <div class="modal-body" id="evBody">
            <div class="text-center">
              <div class="spinner-border text-success" role="status">
                <span class="visually-hidden">Loading...</span>
              </div>
              <p class="mt-2 text-muted">Loading event details...</p>
            </div>
          </div>
        </div>
      `;
      document.body.appendChild(div);
      
      // Close modal when clicking outside
      div.addEventListener('click', function(e) {
        if (e.target === div) {
          closeEventModal();
        }
      });
      
      // Close modal with Escape key
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && div.style.display === 'flex') {
          closeEventModal();
        }
      });
    }
  });
  
  function closeEventModal(){ 
    document.getElementById('eventModalBackdrop').style.display='none';
    document.body.style.overflow = 'auto'; // Re-enable scrolling
  }
  
  async function openEventModal(id){
    try{
      const modal = document.getElementById('eventModalBackdrop');
      const body = document.getElementById('evBody');
      const title = document.getElementById('evTitle');
      
      // Show modal and disable body scroll
      modal.style.display='flex';
      document.body.style.overflow = 'hidden';
      
      // Show loading state
      body.innerHTML = `
        <div class="text-center">
          <div class="spinner-border text-success" role="status">
            <span class="visually-hidden">Loading...</span>
          </div>
          <p class="mt-2 text-muted">Loading event details...</p>
        </div>
      `;
      
      const base = document.querySelector('base')?.href || '';
      const res = await fetch((base ? base : '') + 'api/get_event.php?id='+encodeURIComponent(id), { credentials: 'same-origin' });
      const data = await res.json();
      
      if(!data.success){ 
        window.location.href = 'event_details.php?id='+id; 
        return; 
      }
      
      const e = data.event;
      title.textContent = e.name;
      
      // Format dates
      const dateRange = e.date && e.date!=='0000-00-00' ? 
        new Date(e.date).toLocaleDateString('en-US', { 
          year: 'numeric', 
          month: 'long', 
          day: 'numeric' 
        }) : 
        (e.date_from ? 
          new Date(e.date_from).toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
          }) + (e.date_to && e.date_to!=='0000-00-00' ? 
            ' - ' + new Date(e.date_to).toLocaleDateString('en-US', { 
              year: 'numeric', 
              month: 'long', 
              day: 'numeric' 
            }) : '') : 
          'Date to be announced');
      
      // Format time
      const time = e.start_time ? 
        new Date('1970-01-01T'+e.start_time).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}) : '';
      const end = e.end_time ? 
        new Date('1970-01-01T'+e.end_time).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}) : '';
      
      // Get best image
      const img = e.extras.banner_image || e.image || e.extras.card_image;
      const imgHtml = img ? `
        <div class="event-image-container">
          <img src="${img}" class="event-modal-image" alt="Event Image">
        </div>
      ` : '';
      
      // Build modal content
      const bodyContent = `
        ${imgHtml}
        <div class="event-details">
          <div class="event-meta mb-3">
            <span class="event-type-badge">${e.event_type}</span>
            ${e.grade_level ? `<span class="grade-level-badge">${e.grade_level}</span>` : ''}
        </div>
          
          <div class="event-datetime mb-3">
            <div class="datetime-item">
              <svg class="datetime-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
              </svg>
              <span class="fw-bold">${dateRange}</span>
            </div>
            ${time ? `
              <div class="datetime-item">
                <svg class="datetime-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12,6 12,12 16,14"></polyline>
                </svg>
                <span>${time}${end ? ' - ' + end : ''}</span>
              </div>
            ` : ''}
          </div>
          
          ${e.description ? `
            <div class="event-description mb-4">
              <h6 class="section-title">Description</h6>
              <p class="description-text">${escapeHtml(e.description)}</p>
            </div>
          ` : ''}
          
          <div class="event-info-grid">
            ${e.extras.location ? `
              <div class="info-card">
                <div class="info-icon">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                    <circle cx="12" cy="10" r="3"></circle>
                  </svg>
                </div>
                <div class="info-content">
                  <h6>Location</h6>
                  <p>${escapeHtml(e.extras.location)}</p>
                </div>
              </div>
            ` : ''}
            
            ${e.extras.organizer ? `
              <div class="info-card">
                <div class="info-icon">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                  </svg>
                </div>
                <div class="info-content">
                  <h6>Organizer</h6>
                  <p>${escapeHtml(e.extras.organizer)}</p>
                </div>
              </div>
            ` : ''}
            
            ${e.extras.speakers ? `
              <div class="info-card">
                <div class="info-icon">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                  </svg>
                </div>
                <div class="info-content">
                  <h6>Speakers/Guests</h6>
                  <p>${escapeHtml(e.extras.speakers)}</p>
                </div>
              </div>
            ` : ''}
            
            ${e.extras.highlights ? `
              <div class="info-card full-width">
                <div class="info-icon">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="22,12 18,12 15,21 9,3 6,12 2,12"></polyline>
                  </svg>
                </div>
                <div class="info-content">
                  <h6>Highlights</h6>
                  <div class="highlights-content">${escapeHtml(e.extras.highlights).replace(/\n/g,'<br>')}</div>
                </div>
              </div>
            ` : ''}
          </div>
          
          ${e.extras.cta_text && e.extras.cta_link ? `
            <div class="event-cta mt-4">
              <a class="btn btn-success btn-lg px-4" href="${e.extras.cta_link}" target="_blank" rel="noopener">
                ${escapeHtml(e.extras.cta_text)}
              </a>
            </div>
          ` : ''}
        </div>
      `;
      
      body.innerHTML = bodyContent;
      
    }catch(err){ 
      console.error('Error loading event:', err);
      window.location.href = 'event_details.php?id='+id; 
    }
  }
  
  function escapeHtml(str){ 
    return (str||'').replace(/[&<>"']/g, s=>({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[s])); 
  }
  </script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap"
    rel="stylesheet">
</head>

<body>

  <svg xmlns="http://www.w3.org/2000/svg" style="display: none;">
    <symbol xmlns="http://www.w3.org/2000/svg" id="circle-tick" viewBox="0 0 15 15" stroke-width="0.2">
      <path fill="none" stroke="currentColor" d="M4 7.5L7 10l4-5m-3.5 9.5a7 7 0 1 1 0-14a7 7 0 0 1 0 14Z" />
    </symbol>
    <symbol xmlns="http://www.w3.org/2000/svg" id="navbar-icon" viewBox="0 0 16 16">
      <path fill="currentColor" fill-rule="evenodd"
        d="M14 10.5a.5.5 0 0 0-.5-.5h-3a.5.5 0 0 0 0 1h3a.5.5 0 0 0 .5-.5zm0-3a.5.5 0 0 0-.5-.5h-7a.5.5 0 0 0 0 1h7a.5.5 0 0 0 .5-.5zm0-3a.5.5 0 0 0-.5-.5h-11a.5.5 0 0 0 0 1h11a.5.5 0 0 0 .5-.5z" />
    </symbol>
    <symbol xmlns="http://www.w3.org/2000/symbol" id="location" viewBox="0 0 24 24">
      <path fill="currentColor" fill-rule="evenodd"
        d="M3.25 10.143C3.25 5.244 7.155 1.25 12 1.25c4.845 0 8.75 3.994 8.75 8.893c0 2.365-.674 4.905-1.866 7.099c-1.19 2.191-2.928 4.095-5.103 5.112a4.2 4.2 0 0 1-3.562 0c-2.175-1.017-3.913-2.92-5.103-5.112c-1.192-2.194-1.866-4.734-1.866-7.099M12 2.75c-3.992 0-7.25 3.297-7.25 7.393c0 2.097.603 4.392 1.684 6.383c1.082 1.993 2.612 3.624 4.42 4.469a2.7 2.7 0 0 0 2.291 0c1.809-.845 3.339-2.476 4.421-4.469c1.081-1.99 1.684-4.286 1.684-6.383c0-4.096-3.258-7.393-7.25-7.393m0 5a2.25 2.25 0 1 0 0 4.5a2.25 2.25 0 0 0 0-4.5M8.25 10a3.75 3.75 0 1 1 7.5 0a3.75 3.75 0 0 1-7.5 0"
        clip-rule="evenodd" />
    </symbol>
    <symbol xmlns="http://www.w3.org/2000/svg" id="phone" viewBox="0 0 24 24">
      <path fill="currentColor" fill-rule="evenodd"
        d="M4.718 3.092c1.226-1.291 3.254-1.05 4.268.384l1.26 1.784c.811 1.147.743 2.74-.225 3.76l-.245.257a.25.25 0 0 0-.002.006c-.013.036-.045.152-.013.372c.067.455.418 1.381 1.846 2.884c1.432 1.508 2.3 1.863 2.703 1.929a.608.608 0 0 0 .294-.007l.408-.43c.874-.92 2.236-1.101 3.335-.469l1.91 1.1c1.633.94 2.013 3.239.708 4.613l-1.42 1.495c-.443.467-1.048.866-1.795.94c-1.824.18-6.049-.055-10.478-4.719c-4.134-4.351-4.919-8.136-5.018-9.985l.666-.036l-.666.036c-.049-.914.358-1.697.894-2.262zm3.043 1.25c-.512-.724-1.433-.768-1.956-.217l-1.57 1.652c-.33.35-.505.75-.483 1.149c.08 1.51.731 4.952 4.607 9.032c4.064 4.28 7.809 4.4 9.244 4.259c.283-.028.575-.186.854-.48l1.42-1.495c.614-.646.453-1.808-.368-2.28l-1.91-1.1c-.513-.295-1.114-.204-1.499.202l-.456.48l-.527-.501c.527.5.527.501.526.502l-.001.001l-.003.004l-.007.006l-.014.014a1.007 1.007 0 0 1-.136.112c-.08.056-.186.119-.321.172c-.276.109-.64.167-1.091.094c-.878-.142-2.028-.773-3.55-2.376c-1.528-1.608-2.113-2.807-2.243-3.7c-.067-.454-.014-.817.084-1.092a1.591 1.591 0 0 1 .23-.427l.03-.037l.014-.015l.006-.007l.003-.003l.002-.001s0-.002.533.503l-.532-.505l.287-.302c.445-.469.51-1.263.088-1.86z"
        clip-rule="evenodd" />
      <path fill="currentColor"
        d="M13.26 1.88a.751.751 0 0 1 .861-.62c.025.005.107.02.15.03c.085.018.204.048.352.09c.297.087.712.23 1.21.458c.996.457 2.321 1.256 3.697 2.631c1.376 1.376 2.175 2.702 2.632 3.698c.228.498.37.912.457 1.21a5.727 5.727 0 0 1 .113.454l.005.031a.765.765 0 0 1-.617.878a.75.75 0 0 1-.86-.617a2.82 2.82 0 0 0-.081-.327a7.395 7.395 0 0 0-.38-1.004c-.39-.85-1.092-2.024-2.33-3.262c-1.237-1.238-2.411-1.939-3.262-2.329a7.394 7.394 0 0 0-1.003-.38a5.749 5.749 0 0 0-.318-.08a.759.759 0 0 1-.626-.861" />
      <path fill="currentColor" fill-rule="evenodd"
        d="M13.486 5.33a.75.75 0 0 1 .927-.516l-.206.721l.207-.72h.002l.004.001l.007.002l.02.007a2.995 2.995 0 0 1 .233.089c.146.062.345.158.59.303c.49.29 1.157.77 1.942 1.556c.785.785 1.267 1.453 1.556 1.942c.145.245.241.444.304.59a2.968 2.968 0 0 1 .089.233l.006.02l.002.008l.001.003v.002l-.72.207l.721-.206a.75.75 0 0 1-1.44.422l-.003-.01a3.67 3.67 0 0 0-.25-.504c-.224-.377-.626-.947-1.326-1.647c-.7-.7-1.27-1.102-1.646-1.325a3.674 3.674 0 0 0-.504-.25l-.01-.004a.75.75 0 0 1-.506-.925"
        clip-rule="evenodd" />
    </symbol>
    <symbol xmlns="http://www.w3.org/2000/svg" id="star" viewBox="0 0 512 512">
      <path fill="currentColor"
        d="M394 480a16 16 0 0 1-9.39-3L256 383.76L127.39 477a16 16 0 0 1-24.55-18.08L153 310.35L23 221.2a16 16 0 0 1 9-29.2h160.38l48.4-148.95a16 16 0 0 1 30.44 0l48.4 149H480a16 16 0 0 1 9.05 29.2L359 310.35l50.13 148.53A16 16 0 0 1 394 480" />
    </symbol>
    <symbol xmlns="http://www.w3.org/2000/svg" id="facebook" viewBox="0 0 24 24">
      <path fill="currentColor"
        d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.84 3.44 8.87 8 9.8V15H8v-3h2V9.5C10 7.57 11.57 6 13.5 6H16v3h-2c-.55 0-1 .45-1 1v2h3v3h-3v6.95c5.05-.5 9-4.76 9-9.95z" />
    </symbol>
    <symbol xmlns="http://www.w3.org/2000/svg" id="youtube" viewBox="0 0 32 32">
      <path fill="currentColor"
        d="M29.41 9.26a3.5 3.5 0 0 0-2.47-2.47C24.76 6.2 16 6.2 16 6.2s-8.76 0-10.94.59a3.5 3.5 0 0 0-2.47 2.47A36.13 36.13 0 0 0 2 16a36.13 36.13 0 0 0 .59 6.74a3.5 3.5 0 0 0 2.47 2.47c2.18.59 10.94.59 10.94.59s8.76 0 10.94-.59a3.5 3.5 0 0 0 2.47-2.47A36.13 36.13 0 0 0 30 16a36.13 36.13 0 0 0-.59-6.74ZM13.2 20.2v-8.4l7.27 4.2Z" />
    </symbol>
    <symbol xmlns="http://www.w3.org/2000/svg" id="instagram" viewBox="0 0 256 256">
      <path fill="currentColor"
        d="M128 80a48 48 0 1 0 48 48a48.05 48.05 0 0 0-48-48Zm0 80a32 32 0 1 1 32-32a32 32 0 0 1-32 32Zm48-136H80a56.06 56.06 0 0 0-56 56v96a56.06 56.06 0 0 0 56 56h96a56.06 56.06 0 0 0 56-56V80a56.06 56.06 0 0 0-56-56Zm40 152a40 40 0 0 1-40 40H80a40 40 0 0 1-40-40V80a40 40 0 0 1 40-40h96a40 40 0 0 1 40 40ZM192 76a12 12 0 1 1-12-12a12 12 0 0 1 12 12Z" />
    </symbol>
    <symbol xmlns="http://www.w3.org/2000/svg" id="twitter" viewBox="0 0 24 24">
      <path fill="currentColor"
        d="M22.46 6c-.77.35-1.6.58-2.46.69c.88-.53 1.56-1.37 1.88-2.38c-.83.5-1.75.85-2.72 1.05C18.37 4.5 17.26 4 16 4c-2.35 0-4.27 1.92-4.27 4.29c0 .34.04.67.11.98C8.28 9.09 5.11 7.38 3 4.79c-.37.63-.58 1.37-.58 2.15c0 1.49.75 2.81 1.91 3.56c-.71 0-1.37-.2-1.95-.5v.03c0 2.08 1.48 3.82 3.44 4.21a4.22 4.22 0 0 1-1.93.07a4.28 4.28 0 0 0 4 2.98a8.521 8.521 0 0 1-5.33 1.84c-.34 0-.68-.02-1.02-.06C3.44 20.29 5.7 21 8.12 21C16 21 20.33 14.46 20.33 8.79c0-.19 0-.37-.01-.56c.84-.6 1.56-1.36 2.14-2.23Z" />
    </symbol>
    <symbol xmlns="http://www.w3.org/2000/svg" id="linkedin" viewBox="0 0 512 512">
      <path fill="currentColor"
        d="M444.17 32H70.28C49.85 32 32 46.7 32 66.89v374.72C32 461.91 49.85 480 70.28 480h373.78c20.54 0 35.94-18.21 35.94-38.39V66.89C480.12 46.7 464.6 32 444.17 32Zm-273.3 373.43h-64.18V205.88h64.18ZM141 175.54h-.46c-20.54 0-33.84-15.29-33.84-34.43c0-19.49 13.65-34.42 34.65-34.42s33.85 14.82 34.31 34.42c-.01 19.14-13.31 34.43-34.66 34.43Zm264.43 229.89h-64.18V296.32c0-26.14-9.34-44-32.56-44c-17.74 0-28.24 12-32.91 23.69c-1.75 4.2-2.22 9.92-2.22 15.76v113.66h-64.18V205.88h64.18v27.77c9.34-13.3 23.93-32.44 57.88-32.44c42.13 0 74 27.77 74 87.64Z" />
    </symbol>
    <symbol xmlns="http://www.w3.org/2000/svg" id="search" viewBox="0 0 512 512">
      <path fill="currentColor"
        d="M456.69 421.39L362.6 327.3a173.81 173.81 0 0 0 34.84-104.58C397.44 126.38 319.06 48 222.72 48S48 126.38 48 222.72s78.38 174.72 174.72 174.72A173.81 173.81 0 0 0 327.3 362.6l94.09 94.09a25 25 0 0 0 35.3-35.3M97.92 222.72a124.8 124.8 0 1 1 124.8 124.8a124.95 124.95 0 0 1-124.8-124.8" />
    </symbol>

  </svg>

  <header id="header" class="fixed-top">
    <nav class="header-top first-header bg-dark pt-2 pb-2 px-xl-5">
      <div class="container-fluid">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
          <ul class="info d-flex flex-wrap list-unstyled m-0">
            <li class="location text-white text-capitalize d-flex align-items-center me-4" style="font-size: 15px;">
              <svg class="text-white me-1" width="18" height="18">
                <use xlink:href="#location"></use>
              </svg> Marikina City
            </li>
            <li class="phone text-white text-capitalize d-flex align-items-center me-4" style="font-size: 15px;">
              <svg class="text-white me-1" width="18" height="18">
                <use xlink:href="#phone"></use>
              </svg> 666 333 9999
            </li>
          </ul>
          <ul class="social-links d-flex flex-wrap list-unstyled m-0">
            <li class="social me-3">
              <a href="#">
                <svg class="text-white me-1" width="18" height="18">
                  <use xlink:href="#facebook"></use>
                </svg>
              </a>
            </li>
            <li class="social me-3">
              <a href="#">
                <svg class="text-white me-1" width="18" height="18">
                  <use xlink:href="#twitter"></use>
                </svg>
              </a>
            </li>
            <li class="social me-3">
              <a href="#">
                <svg class="text-white me-1" width="18" height="18">
                  <use xlink:href="#linkedin"></use>
                </svg>
              </a>
            </li>
            <li class="social me-3">
              <a href="#">
                <svg class="text-white me-1" width="18" height="18">
                  <use xlink:href="#instagram"></use>
                </svg>
              </a>
            </li>
            <li class="social me-3">
              <a href="#">
                <svg class="text-white me-1" width="18" height="18">
                  <use xlink:href="#youtube"></use>
                </svg>
              </a>
            </li>
          </ul>
        </div>
      </div>
    </nav>
    <nav id="primary-header" class="navbar second-header navbar-expand-lg py-2 px-xl-5">
      <div class="container-fluid">
        <a class="navbar-brand" href="home.php">
          <img src="images/main-logo.png" class="logo img-fluid">
        </a>
        <button class="navbar-toggler border-0 d-flex d-lg-none order-3 p-2 shadow-none" type="button"
          data-bs-toggle="offcanvas" data-bs-target="#bdNavbar" aria-controls="bdNavbar" aria-expanded="false">
          <svg class=" text-white" width="60" height="60">
            <use xlink:href="#navbar-icon"></use>
          </svg>
        </button>
        <div class="header-bottom offcanvas offcanvas-end" id="bdNavbar" aria-labelledby="bdNavbarOffcanvasLabel">
          <div class="offcanvas-header px-4 pb-0 mt-3">
            <button type="button" class="btn-close btn-close-black" data-bs-dismiss="offcanvas" aria-label="Close"
              data-bs-target="#bdNavbar"></button>
          </div>
          <div class="offcanvas-body align-items-center justify-content-end">
            <ul class="navbar-nav mb-2 mb-lg-0">
              <li class="nav-item px-4">
                <a class="nav-link active p-0" aria-current="page" href="home.php">Home</a>
              </li>
              <li class="nav-item px-4">
                <a class="nav-link p-0" href="#facilities">Facilities</a>
              </li>
              <li class="nav-item px-4">
                <a class="nav-link p-0" href="#events">Events</a>
              </li>
              <li class="nav-item px-4">
                <a class="nav-link p-0" href="login.php">Login</a>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </nav>
  </header>

  <section id="slider">
    <div class="swiper slider position-relative">
      <div class="swiper-wrapper">
        <div class="swiper-slide d-flex"
          style="background-image: url(images/marikina.jpg); background-size: cover; background-repeat: no-repeat; height: 90vh; background-position: center; height: 90vh;">
        </div>
        <div class="swiper-slide d-flex"
          style="background-image: url(images/cainta.jpg); background-size: cover; background-repeat: no-repeat; height: 90vh; background-position: center; height: 90vh;">
        </div>
        <div class="swiper-slide d-flex"
          style="background-image: url(images/rodriguez.jpg); background-size: cover; background-repeat: no-repeat; height: 90vh; background-position: center; height: 90vh;">
        </div>
      </div>
    </div>
  </section>

  <section id="features" class="z-1">
    <div class="container">
      <h2 class="display-5 d-block d-lg-none text-center fw-semibold">Our Features</h2>
      <div class="row g-lg-0 mt-5 mt-lg-0">
        <div class="col-md-4 text-center">
          <img src="images/feature1.jpg" class="img-fluid" alt="img">
          <a href="#"><p class="text-white py-3 m-0 bg-primary">Career-Oriented Curriculum</p></a>
        </div>
        <div class="col-md-4 text-center">
          <img src="images/feature2.jpg" class="img-fluid" alt="img">
          <a href="#"><p class="text-white py-3 m-0 bg-tertiary">Skills for Professional Success</p></a>
        </div>
        <div class="col-md-4 text-center">
          <img src="images/feature3.jpg" class="img-fluid" alt="img">
          <a href="#"><p class="text-white py-3 m-0 bg-secondary">Supportive Environment</p></a>
        </div>
      </div>
    </div>
  </section>

  <section id="about" class="bg-background position-relative">
    <div class="container">
      <div class="row align-items-center g-lg-5">
        <div class="col-md-6">
          <div class="feature d-flex">
            <div class="me-4">
              <svg class="" width="100" height="100">
                <use xlink:href="#circle-tick"></use>
              </svg>
            </div>
            <div>
              <h6>Featured Programs</h6>
              <p>
                Discover our acclaimed programs designed to unlock your potential. From advanced academic
                courses to a rich tapestry of extracurricular activities, FEU Roosevelt Marikina provides a holistic education that goes
                beyond the classroom.
              </p>
            </div>
          </div>
          <div class="feature d-flex mt-4">
            <div class="me-4">
              <svg class="" width="100" height="100">
                <use xlink:href="#circle-tick"></use>
              </svg>
            </div>
            <div>
              <h6>Campus Life</h6>
              <p>
                Experience vibrant campus life at our Marikina campus. Join us for student activities, academic events, and interactive programs to get a firsthand look at the dynamic learning experiences FEU Roosevelt offers.
              </p>
            </div>
          </div>
        </div>

        <div class="col-md-6 mt-5">
          <div class="bg-primary p-5">
            <h4 class="text-white mt-3">Future-Ready Learning</h4>
            <p class="text-white my-4">A member of the FEU Group of Schools, FEU Roosevelt brings Far Eastern University's quality education to Metro East through our Marikina campus.</p>
            <a href="#facilities" class="text-white text-uppercase mb-3 fs-6 text-decoration-underline">Learn more about our facilities</a>
          </div>
        </div>
      </div>
    </div>

    <section id="courses" class="z-1">
      <div class="container">
        <h2 class="display-5 text-center fw-semibold">Our Courses</h2>
        <div class="row g-lg-0 mt-4">
          <div class="col-md-4 text-center">
            <img src="images/course1.jpg" class="img-fluid" alt="img">
            <a href="#"><p class="text-white py-3 m-0 bg-primary">Information Technology</p></a>
          </div>
          <div class="col-md-4 text-center">
            <img src="images/course2.jpg" class="img-fluid" alt="img">
            <a href="#"><p class="text-white py-3 m-0 bg-tertiary">Business Administration</p></a>
          </div>
          <div class="col-md-4 text-center">
            <img src="images/course3.jpg" class="img-fluid" alt="img">
            <a href="#"><p class="text-white py-3 m-0 bg-secondary">Multi-media Arts</p></a>
          </div>
        </div>
      </div>
    </section>
  </section>



  <section id="facilities" class="position-relative padding-medium">
    <div class="container facility-block z-1">
      <div class="text-start p-5" style="background: #FBB911;">
        <h2 class="display-5 fw-semibold">Our Facilities</h2>
        <p>Immerse yourself in a conducive learning environment with our top-notch facilities. State-of-the-art
          laboratories, extensive libraries, and modern classrooms create a setting where curiosity and exploration
          flourish.</p>
      </div>
    </div>
    <div class="container-fluid">
      <div class="row g-3 mt-3 mt-lg-0">
        <div class="col-md-6 text-center">
          <div class="product-item position-relative bg-black overflow-hidden">
            <img src="images/facility1.png" class="post-image img-fluid"  alt="img">
            <div class="product-description position-absolute top-50 start-50 translate-middle p-3">
              <h3 class="mb-2 display-6 text-white">TLE Lab</h3>
              <p class="product-paragraph d-none d-lg-block m-0 text-white">A hands-on learning space equipped with tools and facilities for developing technical, livelihood, and practical skills.</p>
              <a href="#">
                <p class="text-decoration-underline text-white m-0 mt-2">More info</p>
              </a>
            </div>
          </div>
        </div>
        <div class="col-md-6 text-center">
          <div class="product-item position-relative bg-black overflow-hidden">
            <img src="images/facility2.png" class="post-image img-fluid"  alt="img">
            <div class="product-description position-absolute top-50 start-50 translate-middle p-3">
              <h3 class="mb-2 display-6 text-white">Science Lab</h3>
              <p class="product-paragraph d-none d-lg-block m-0 text-white">A well-equipped laboratory designed for conducting experiments and fostering scientific inquiry and discovery.</p>
              <a href="#">
                <p class="text-decoration-underline text-white m-0 mt-2">More info</p>
              </a>
            </div>
          </div>
        </div>
        <div class="col-md-6 text-center">
          <div class="product-item position-relative bg-black overflow-hidden">
            <img src="images/facility3.png" class="post-image img-fluid"  alt="img">
            <div class="product-description position-absolute top-50 start-50 translate-middle p-3">
              <h3 class="mb-2 display-6 text-white">Library</h3>
              <p class="product-paragraph d-none d-lg-block m-0 text-white">A resource center that provides books, references, and digital materials to support research, study, and learning.</p>
              <a href="#">
                <p class="text-decoration-underline text-white m-0 mt-2">More info</p>
              </a>
            </div>
          </div>
        </div>
        <div class="col-md-6 text-center">
          <div class="product-item position-relative bg-black overflow-hidden">
            <img src="images/facility4.png" class="post-image img-fluid"  alt="img">
            <div class="product-description position-absolute top-50 start-50 translate-middle p-3">
              <h3 class="mb-2 display-6 text-white">Computer Lab</h3>
              <p class="product-paragraph d-none d-lg-block m-0 text-white">A technology-driven workspace with computers and software for digital learning, programming, and research activities.</p>
              <a href="#">
                <p class="text-decoration-underline text-white m-0 mt-2">More info</p>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

<section id="events">
  <div class="container my-5">
    <h2 class="display-5 text-center fw-semibold mb-4">Upcoming Events</h2>
    <div class="row g-4 justify-content-center">
      <?php
        $sql = "SELECT id, name, description, date, date_from, date_to, start_time, event_type, image
                FROM event 
                WHERE event_type = 'Non-academic' AND status = 'Upcoming' 
                ORDER BY COALESCE(date, date_from) ASC 
                LIMIT 9";
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0):
          while($row = $result->fetch_assoc()):
            // Handle date
            if (!empty($row['date']) && $row['date'] != "0000-00-00") {
              $eventDate = date("M d, Y", strtotime($row['date']));
              $dateForBadge = $row['date'];
            } elseif (!empty($row['date_from']) && !empty($row['date_to'])) {
              $eventDate = date("M d, Y", strtotime($row['date_from'])) . " - " . date("M d, Y", strtotime($row['date_to']));
              $dateForBadge = $row['date_from'];
            } else {
              $eventDate = "Date to be announced";
              $dateForBadge = null;
            }

            $eventTime = !empty($row['start_time']) ? date("h:i A", strtotime($row['start_time'])) : null;

            // Normalize image path for portability (local/Hostinger)
            $eventImage = !empty($row['image']) ? event_image_src_from_db($row['image']) : null;
            $eventImageFs = $eventImage ? event_image_filesystem_path($eventImage) : null;
      ?>
        <div class="col-lg-4 col-md-6 col-sm-12">
          <div class="card h-100 shadow-sm border-0 rounded-3 overflow-hidden hover-shadow">
            <div class="position-relative">
              <?php if ($eventImage && $eventImageFs && file_exists($eventImageFs)): ?>
                <img src="<?= htmlspecialchars($eventImage) ?>" 
                     class="card-img-top img-fluid" 
                     style="height: 220px; object-fit: cover;" 
                     alt="Event Image">
              <?php else: ?>
                <div class="d-flex align-items-center justify-content-center bg-light text-muted" style="height:220px;">
                  <span>No image available</span>
                </div>
              <?php endif; ?>

              <!-- Date Badge -->
              <div class="position-absolute top-0 end-0 m-2">
                <?php if ($dateForBadge): ?>
                  <div class="bg-success text-white px-3 py-1 rounded-2 text-center shadow-sm">
                    <div class="fw-bold"><?= date("d", strtotime($dateForBadge)) ?></div>
                    <small class="text-uppercase"><?= date("M", strtotime($dateForBadge)) ?></small>
                  </div>
                <?php else: ?>
                  <div class="bg-secondary text-white px-3 py-1 rounded-2 shadow-sm">
                    <small>TBA</small>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <div class="card-body p-4">
              <small class="text-muted d-block mb-1">
                Event - <?= $eventDate ?><?= $eventTime ? " | $eventTime" : "" ?>
              </small>
              <h5 class="card-title text-dark fw-bold mb-2">
                <a href="event_details.php?id=<?= (int)$row['id'] ?>" class="text-decoration-none text-success">
                  <?= htmlspecialchars($row['name']) ?>
                </a>
              </h5>
              <?php if (!empty($row['description'])): ?>
                <p class="card-text text-muted small mb-0" 
                   style="overflow:hidden; text-overflow:ellipsis; display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical;">
                  <?= htmlspecialchars($row['description']) ?>
                </p>
              <?php endif; ?>
              <div class="mt-3 d-flex justify-content-end">
                <a href="#" onclick="openEventModal(<?= (int)$row['id'] ?>);return false;" class="btn btn-sm btn-success px-3">Learn more</a>
              </div>
            </div>

          </div>
        </div>
      <?php
          endwhile;
        else:
      ?>
        <div class="col-12 text-center py-5">
          <h4 class="text-muted">No upcoming events at this time.</h4>
          <p class="text-muted">Please check back soon for exciting updates!</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Optional Hover Effect -->
<style>
  .hover-shadow:hover {
    transform: translateY(-5px);
    transition: 0.3s ease-in-out;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15) !important;
  }
</style>



  <footer id="footer" class="bg-primary">
    <div class="container padding-medium pb-5">
      <div class="row flex-wrap justify-content-between">
        <div class="col-lg-6 col-md-6 col-sm-6 pb-3 mb-4">
          <div class="footer-menu">
            <a class="navbar-brand" href="home.php">
              <img src="images/footer-logo.png" class="logo img-fluid">
            </a>
            <div class="mt-4 text-white">
              <p>A member of the FEU Group of Schools, FEU Roosevelt brings Far Eastern University's quality education to Metro East through our Marikina campus.</p>
            </div>
            <ul class="social-links d-flex flex-wrap list-unstyled m-0 mt-5">
              <li class="social me-3">
                <a href="#">
                  <svg class="text-white me-1" width="26" height="26">
                    <use xlink:href="#facebook"></use>
                  </svg>
                </a>
              </li>
              <li class="social me-3">
                <a href="#">
                  <svg class="text-white me-1" width="26" height="26">
                    <use xlink:href="#twitter"></use>
                  </svg>
                </a>
              </li>
              <li class="social me-3">
                <a href="#">
                  <svg class="text-white me-1" width="26" height="26">
                    <use xlink:href="#linkedin"></use>
                  </svg>
                </a>
              </li>
              <li class="social me-3">
                <a href="#">
                  <svg class="text-white me-1" width="26" height="26">
                    <use xlink:href="#instagram"></use>
                  </svg>
                </a>
              </li>
              <li class="social me-3">
                <a href="#">
                  <svg class="text-white me-1" width="26" height="26">
                    <use xlink:href="#youtube"></use>
                  </svg>
                </a>
              </li>
            </ul>
          </div>
        </div>
        <div class="col-lg-2 col-md-6 col-sm-6 pb-3">
          <div class="footer-menu">
            <h5 class="text-white widget-title pb-2 fw-semibold">Quick Links</h5>
            <ul class="menu-list d-flex flex-column list-unstyled">
              <li class="pb-2 text-white">
                <a href="home.php" class="fw-light">Home</a>
              </li>
              <li class="pb-2 text-white">
                <a href="#facilities" class="fw-light">Facilities</a>
              </li>
              <li class="pb-2 text-white">
                <a href="#events" class="fw-light">Events</a>
              </li>
              <li class="pb-2 text-white">
                <a href="login.php" class="fw-light">Login</a>
              </li>
            </ul>
          </div>
        </div>
        <div class="col-lg-2 col-md-6 col-sm-6  pb-3">
          <div class="footer-menu">
            <h5 class="text-white widget-title pb-2 fw-semibold">Programs</h5>
            <ul class="menu-list d-flex flex-column list-unstyled">
              <li class="pb-2 text-white">
                <a href="#" class="fw-light">Information Technology</a>
              </li>
              <li class="pb-2 text-white">
                <a href="#" class="fw-light">Business Administration</a>
              </li>
              <li class="pb-2 text-white">
                <a href="#" class="fw-light">Multi-media Arts</a>
              </li>
              <li class="pb-2 text-white">
                <a href="#" class="fw-light">Courses</a>
              </li>
            </ul>
          </div>
        </div>
        <div class="col-lg-2 col-md-6 col-sm-6 pb-3">
          <div class="footer-menu">
            <h6 class="text-white widget-title pb-2 fw-semibold">Contact</h6>
            <ul class="menu-list d-flex flex-column list-unstyled">
              <li class="pb-2 text-white">
                <a href="#" class="fw-light">Marikina Campus</a>
              </li>
              <li class="pb-2 text-white">
                <a href="#" class="fw-light">Admission</a>
              </li>
              <li class="pb-2 text-white">
                <a href="#" class="fw-light">Contact Us</a>
              </li>
              <li class="pb-2 text-white">
                <a href="#" class="fw-light">Visit Us</a>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
    <hr class="text-white">
    <div class="container">
      <div class="footer-bottom d-md-flex justify-content-between py-4">
        <p class="text-white mb-0">© 2025 FEU Roosevelt Marikina - All rights reserved</p>
      </div>
    </div>
  </footer>

  <!-- Video Popup -->
  <div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-body">
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
            <svg class="bi" width="40" height="40">
              <use xlink:href="#close-sharp"></use>
            </svg>
          </button>
          <div class="ratio ratio-16x9">
            <iframe class="embed-responsive-item" src="" id="video" allowscriptaccess="always"
              allow="autoplay"></iframe>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="js/jquery-1.11.0.min.js"></script>
  <script type="text/javascript" src="js/bootstrap.bundle.min.js"></script>
  <script type="text/javascript" src="js/plugins.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/swiper/swiper-bundle.min.js"></script>
  <script type="text/javascript" src="js/script.js"></script>
  <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>

  <style>
    .feu-text-green { color: #006747; }
    .campus-card { transition: transform 0.3s ease; }
    .campus-card:hover { transform: translateY(-5px); }
    
    /* Enhanced Event Modal Styles */
    .event-modal-backdrop {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.6);
      display: none;
      justify-content: center;
      align-items: center;
      z-index: 9999;
      padding: 20px;
      backdrop-filter: blur(4px);
    }
    
    .event-modal {
      background: white;
      border-radius: 16px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
      max-width: 800px;
      width: 100%;
      max-height: 90vh;
      overflow: hidden;
      position: relative;
      animation: modalSlideIn 0.3s ease-out;
    }
    
    @keyframes modalSlideIn {
      from {
        opacity: 0;
        transform: translateY(-50px) scale(0.95);
      }
      to {
        opacity: 1;
        transform: translateY(0) scale(1);
      }
    }
    
    .modal-header {
      background: linear-gradient(135deg, #006747 0%, #004d36 100%);
      color: white;
      padding: 0;
      border: none;
    }
    
    .modal-header-content {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 20px 24px;
    }
    
    .modal-title {
      margin: 0;
      font-size: 1.5rem;
      font-weight: 600;
      color: white;
    }
    
    .modal-close {
      background: none;
      border: none;
      color: white;
      cursor: pointer;
      padding: 8px;
      border-radius: 8px;
      transition: background-color 0.2s ease;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    
    .modal-close:hover {
      background-color: rgba(255, 255, 255, 0.1);
    }
    
    .modal-body {
      padding: 24px;
      max-height: calc(90vh - 80px);
      overflow-y: auto;
    }
    
    .event-image-container {
      margin-bottom: 20px;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    
    .event-modal-image {
      width: 100%;
      height: 250px;
      object-fit: cover;
      display: block;
    }
    
    .event-details {
      color: #333;
    }
    
    .event-meta {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
    }
    
    .event-type-badge {
      background: #e8f5e8;
      color: #006747;
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 0.875rem;
      font-weight: 500;
      border: 1px solid #c3e6c3;
    }
    
    .grade-level-badge {
      background: #f0f8ff;
      color: #0066cc;
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 0.875rem;
      font-weight: 500;
      border: 1px solid #b3d9ff;
    }
    
    .event-datetime {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    
    .datetime-item {
      display: flex;
      align-items: center;
      gap: 12px;
      color: #555;
    }
    
    .datetime-icon {
      color: #006747;
      flex-shrink: 0;
    }
    
    .section-title {
      color: #006747;
      font-weight: 600;
      margin-bottom: 12px;
      font-size: 1.1rem;
    }
    
    .description-text {
      line-height: 1.6;
      color: #555;
      margin: 0;
    }
    
    .event-info-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 16px;
      margin-top: 20px;
    }
    
    .info-card {
      background: #f8f9fa;
      border: 1px solid #e9ecef;
      border-radius: 12px;
      padding: 20px;
      display: flex;
      gap: 16px;
      transition: all 0.2s ease;
    }
    
    .info-card:hover {
      box-shadow: 0 4px 12px rgba(0, 103, 71, 0.1);
      border-color: #c3e6c3;
    }
    
    .info-card.full-width {
      grid-column: 1 / -1;
    }
    
    .info-icon {
      color: #006747;
      flex-shrink: 0;
      margin-top: 2px;
    }
    
    .info-content h6 {
      color: #006747;
      font-weight: 600;
      margin: 0 0 8px 0;
      font-size: 0.95rem;
    }
    
    .info-content p {
      color: #555;
      margin: 0;
      line-height: 1.5;
    }
    
    .highlights-content {
      line-height: 1.6;
      color: #555;
    }
    
    .event-cta {
      text-align: center;
      padding-top: 20px;
      border-top: 1px solid #e9ecef;
    }
    
    .event-cta .btn {
      background: linear-gradient(135deg, #006747 0%, #004d36 100%);
      border: none;
      border-radius: 8px;
      font-weight: 500;
      transition: all 0.2s ease;
    }
    
    .event-cta .btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(0, 103, 71, 0.3);
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
      .event-modal-backdrop {
        padding: 10px;
      }
      
      .event-modal {
        max-height: 95vh;
        border-radius: 12px;
      }
      
      .modal-header-content {
        padding: 16px 20px;
      }
      
      .modal-title {
        font-size: 1.25rem;
      }
      
      .modal-body {
        padding: 20px;
        max-height: calc(95vh - 70px);
      }
      
      .event-modal-image {
        height: 200px;
      }
      
      .event-info-grid {
        grid-template-columns: 1fr;
        gap: 12px;
      }
      
      .info-card {
        padding: 16px;
      }
      
      .event-datetime {
        gap: 6px;
      }
      
      .datetime-item {
        gap: 8px;
      }
    }
    
    @media (max-width: 480px) {
      .event-modal-backdrop {
        padding: 5px;
      }
      
      .modal-header-content {
        padding: 12px 16px;
      }
      
      .modal-body {
        padding: 16px;
      }
      
      .event-modal-image {
        height: 180px;
      }
      
      .info-card {
        padding: 12px;
        flex-direction: column;
        gap: 8px;
      }
      
      .info-icon {
        align-self: flex-start;
      }
    }
  </style>

</body>
</html>





  <section id="facilities" class="position-relative padding-medium">

    <div class="container facility-block z-1">

      <div class="text-start p-5" style="background: #FBB911;">

        <h2 class="display-5 fw-semibold">Our Facilities</h2>

        <p>Immerse yourself in a conducive learning environment with our top-notch facilities. State-of-the-art

          laboratories, extensive libraries, and modern classrooms create a setting where curiosity and exploration

          flourish.</p>

      </div>

    </div>

    <div class="container-fluid">

      <div class="row g-3 mt-3 mt-lg-0">

        <div class="col-md-6 text-center">

          <div class="product-item position-relative bg-black overflow-hidden">

            <img src="images/facility1.png" class="post-image img-fluid"  alt="img">

            <div class="product-description position-absolute top-50 start-50 translate-middle p-3">

              <h3 class="mb-2 display-6 text-white">TLE Lab</h3>

              <p class="product-paragraph d-none d-lg-block m-0 text-white">A hands-on learning space equipped with tools and facilities for developing technical, livelihood, and practical skills.</p>

              <a href="#">

                <p class="text-decoration-underline text-white m-0 mt-2">More info</p>

              </a>

            </div>

          </div>

        </div>

        <div class="col-md-6 text-center">

          <div class="product-item position-relative bg-black overflow-hidden">

            <img src="images/facility2.png" class="post-image img-fluid"  alt="img">

            <div class="product-description position-absolute top-50 start-50 translate-middle p-3">

              <h3 class="mb-2 display-6 text-white">Science Lab</h3>

              <p class="product-paragraph d-none d-lg-block m-0 text-white">A well-equipped laboratory designed for conducting experiments and fostering scientific inquiry and discovery.</p>

              <a href="#">

                <p class="text-decoration-underline text-white m-0 mt-2">More info</p>

              </a>

            </div>

          </div>

        </div>

        <div class="col-md-6 text-center">

          <div class="product-item position-relative bg-black overflow-hidden">

            <img src="images/facility3.png" class="post-image img-fluid"  alt="img">

            <div class="product-description position-absolute top-50 start-50 translate-middle p-3">

              <h3 class="mb-2 display-6 text-white">Library</h3>

              <p class="product-paragraph d-none d-lg-block m-0 text-white">A resource center that provides books, references, and digital materials to support research, study, and learning.</p>

              <a href="#">

                <p class="text-decoration-underline text-white m-0 mt-2">More info</p>

              </a>

            </div>

          </div>

        </div>

        <div class="col-md-6 text-center">

          <div class="product-item position-relative bg-black overflow-hidden">

            <img src="images/facility4.png" class="post-image img-fluid"  alt="img">

            <div class="product-description position-absolute top-50 start-50 translate-middle p-3">

              <h3 class="mb-2 display-6 text-white">Computer Lab</h3>

              <p class="product-paragraph d-none d-lg-block m-0 text-white">A technology-driven workspace with computers and software for digital learning, programming, and research activities.</p>

              <a href="#">

                <p class="text-decoration-underline text-white m-0 mt-2">More info</p>

              </a>

            </div>

          </div>

        </div>

      </div>

    </div>

  </section>



<section id="events">

  <div class="container my-5">

    <h2 class="display-5 text-center fw-semibold mb-4">Upcoming Events</h2>

    <div class="row g-4 justify-content-center">

      <?php

        $sql = "SELECT id, name, description, date, date_from, date_to, start_time, event_type, image

                FROM event 

                WHERE event_type = 'Non-academic' AND status = 'Upcoming' 

                ORDER BY COALESCE(date, date_from) ASC 

                LIMIT 9";

        $result = $conn->query($sql);



        if ($result && $result->num_rows > 0):

          while($row = $result->fetch_assoc()):

            // Handle date

            if (!empty($row['date']) && $row['date'] != "0000-00-00") {

              $eventDate = date("M d, Y", strtotime($row['date']));

              $dateForBadge = $row['date'];

            } elseif (!empty($row['date_from']) && !empty($row['date_to'])) {

              $eventDate = date("M d, Y", strtotime($row['date_from'])) . " - " . date("M d, Y", strtotime($row['date_to']));

              $dateForBadge = $row['date_from'];

            } else {

              $eventDate = "Date to be announced";

              $dateForBadge = null;

            }



            $eventTime = !empty($row['start_time']) ? date("h:i A", strtotime($row['start_time'])) : null;



            // Normalize image path for portability (local/Hostinger)

            $eventImage = !empty($row['image']) ? event_image_src_from_db($row['image']) : null;

            $eventImageFs = $eventImage ? event_image_filesystem_path($eventImage) : null;

      ?>

        <div class="col-lg-4 col-md-6 col-sm-12">

          <div class="card h-100 shadow-sm border-0 rounded-3 overflow-hidden hover-shadow">

            <div class="position-relative">

              <?php if ($eventImage && $eventImageFs && file_exists($eventImageFs)): ?>

                <img src="<?= htmlspecialchars($eventImage) ?>" 

                     class="card-img-top img-fluid" 

                     style="height: 220px; object-fit: cover;" 

                     alt="Event Image">

              <?php else: ?>

                <div class="d-flex align-items-center justify-content-center bg-light text-muted" style="height:220px;">

                  <span>No image available</span>

                </div>

              <?php endif; ?>



              <!-- Date Badge -->

              <div class="position-absolute top-0 end-0 m-2">

                <?php if ($dateForBadge): ?>

                  <div class="bg-success text-white px-3 py-1 rounded-2 text-center shadow-sm">

                    <div class="fw-bold"><?= date("d", strtotime($dateForBadge)) ?></div>

                    <small class="text-uppercase"><?= date("M", strtotime($dateForBadge)) ?></small>

                  </div>

                <?php else: ?>

                  <div class="bg-secondary text-white px-3 py-1 rounded-2 shadow-sm">

                    <small>TBA</small>

                  </div>

                <?php endif; ?>

              </div>

            </div>



            <div class="card-body p-4">

              <small class="text-muted d-block mb-1">

                Event - <?= $eventDate ?><?= $eventTime ? " | $eventTime" : "" ?>

              </small>

              <h5 class="card-title text-dark fw-bold mb-2">

                <a href="event_details.php?id=<?= (int)$row['id'] ?>" class="text-decoration-none text-success">

                  <?= htmlspecialchars($row['name']) ?>

                </a>

              </h5>

              <?php if (!empty($row['description'])): ?>

                <p class="card-text text-muted small mb-0" 

                   style="overflow:hidden; text-overflow:ellipsis; display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical;">

                  <?= htmlspecialchars($row['description']) ?>

                </p>

              <?php endif; ?>

              <div class="mt-3 d-flex justify-content-end">

                <a href="#" onclick="openEventModal(<?= (int)$row['id'] ?>);return false;" class="btn btn-sm btn-success px-3">Learn more</a>

              </div>

            </div>



          </div>

        </div>

      <?php

          endwhile;

        else:

      ?>

        <div class="col-12 text-center py-5">

          <h4 class="text-muted">No upcoming events at this time.</h4>

          <p class="text-muted">Please check back soon for exciting updates!</p>

        </div>

      <?php endif; ?>

    </div>

  </div>

</section>



<!-- Optional Hover Effect -->

<style>

  .hover-shadow:hover {

    transform: translateY(-5px);

    transition: 0.3s ease-in-out;

    box-shadow: 0 8px 20px rgba(0,0,0,0.15) !important;

  }

</style>







  <footer id="footer" class="bg-primary">

    <div class="container padding-medium pb-5">

      <div class="row flex-wrap justify-content-between">

        <div class="col-lg-6 col-md-6 col-sm-6 pb-3 mb-4">

          <div class="footer-menu">

            <a class="navbar-brand" href="home.php">

              <img src="images/footer-logo.png" class="logo img-fluid">

            </a>

            <div class="mt-4 text-white">

              <p>A member of the FEU Group of Schools, FEU Roosevelt brings Far Eastern University's quality education to Metro East through our Marikina campus.</p>

            </div>

            <ul class="social-links d-flex flex-wrap list-unstyled m-0 mt-5">

              <li class="social me-3">

                <a href="#">

                  <svg class="text-white me-1" width="26" height="26">

                    <use xlink:href="#facebook"></use>

                  </svg>

                </a>

              </li>

              <li class="social me-3">

                <a href="#">

                  <svg class="text-white me-1" width="26" height="26">

                    <use xlink:href="#twitter"></use>

                  </svg>

                </a>

              </li>

              <li class="social me-3">

                <a href="#">

                  <svg class="text-white me-1" width="26" height="26">

                    <use xlink:href="#linkedin"></use>

                  </svg>

                </a>

              </li>

              <li class="social me-3">

                <a href="#">

                  <svg class="text-white me-1" width="26" height="26">

                    <use xlink:href="#instagram"></use>

                  </svg>

                </a>

              </li>

              <li class="social me-3">

                <a href="#">

                  <svg class="text-white me-1" width="26" height="26">

                    <use xlink:href="#youtube"></use>

                  </svg>

                </a>

              </li>

            </ul>

          </div>

        </div>

        <div class="col-lg-2 col-md-6 col-sm-6 pb-3">

          <div class="footer-menu">

            <h5 class="text-white widget-title pb-2 fw-semibold">Quick Links</h5>

            <ul class="menu-list d-flex flex-column list-unstyled">

              <li class="pb-2 text-white">

                <a href="home.php" class="fw-light">Home</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#facilities" class="fw-light">Facilities</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#events" class="fw-light">Events</a>

              </li>

              <li class="pb-2 text-white">

                <a href="login.php" class="fw-light">Login</a>

              </li>

            </ul>

          </div>

        </div>

        <div class="col-lg-2 col-md-6 col-sm-6  pb-3">

          <div class="footer-menu">

            <h5 class="text-white widget-title pb-2 fw-semibold">Programs</h5>

            <ul class="menu-list d-flex flex-column list-unstyled">

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Information Technology</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Business Administration</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Multi-media Arts</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Courses</a>

              </li>

            </ul>

          </div>

        </div>

        <div class="col-lg-2 col-md-6 col-sm-6 pb-3">

          <div class="footer-menu">

            <h6 class="text-white widget-title pb-2 fw-semibold">Contact</h6>

            <ul class="menu-list d-flex flex-column list-unstyled">

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Marikina Campus</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Admission</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Contact Us</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Visit Us</a>

              </li>

            </ul>

          </div>

        </div>

      </div>

    </div>

    <hr class="text-white">

    <div class="container">

      <div class="footer-bottom d-md-flex justify-content-between py-4">

        <p class="text-white mb-0">© 2025 FEU Roosevelt Marikina - All rights reserved</p>

      </div>

    </div>

  </footer>



  <!-- Video Popup -->

  <div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"

    aria-hidden="true">

    <div class="modal-dialog" role="document">

      <div class="modal-content">

        <div class="modal-body">

          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">

            <svg class="bi" width="40" height="40">

              <use xlink:href="#close-sharp"></use>

            </svg>

          </button>

          <div class="ratio ratio-16x9">

            <iframe class="embed-responsive-item" src="" id="video" allowscriptaccess="always"

              allow="autoplay"></iframe>

          </div>

        </div>

      </div>

    </div>

  </div>



  <script src="js/jquery-1.11.0.min.js"></script>

  <script type="text/javascript" src="js/bootstrap.bundle.min.js"></script>

  <script type="text/javascript" src="js/plugins.js"></script>

  <script src="https://cdn.jsdelivr.net/npm/swiper/swiper-bundle.min.js"></script>

  <script type="text/javascript" src="js/script.js"></script>

  <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>



  <style>

    .feu-text-green { color: #006747; }

    .campus-card { transition: transform 0.3s ease; }

    .campus-card:hover { transform: translateY(-5px); }

  </style>



</body>

</html>







  <section id="facilities" class="position-relative padding-medium">

    <div class="container facility-block z-1">

      <div class="text-start p-5" style="background: #FBB911;">

        <h2 class="display-5 fw-semibold">Our Facilities</h2>

        <p>Immerse yourself in a conducive learning environment with our top-notch facilities. State-of-the-art

          laboratories, extensive libraries, and modern classrooms create a setting where curiosity and exploration

          flourish.</p>

      </div>

    </div>

    <div class="container-fluid">

      <div class="row g-3 mt-3 mt-lg-0">

        <div class="col-md-6 text-center">

          <div class="product-item position-relative bg-black overflow-hidden">

            <img src="images/facility1.png" class="post-image img-fluid"  alt="img">

            <div class="product-description position-absolute top-50 start-50 translate-middle p-3">

              <h3 class="mb-2 display-6 text-white">TLE Lab</h3>

              <p class="product-paragraph d-none d-lg-block m-0 text-white">A hands-on learning space equipped with tools and facilities for developing technical, livelihood, and practical skills.</p>

              <a href="#">

                <p class="text-decoration-underline text-white m-0 mt-2">More info</p>

              </a>

            </div>

          </div>

        </div>

        <div class="col-md-6 text-center">

          <div class="product-item position-relative bg-black overflow-hidden">

            <img src="images/facility2.png" class="post-image img-fluid"  alt="img">

            <div class="product-description position-absolute top-50 start-50 translate-middle p-3">

              <h3 class="mb-2 display-6 text-white">Science Lab</h3>

              <p class="product-paragraph d-none d-lg-block m-0 text-white">A well-equipped laboratory designed for conducting experiments and fostering scientific inquiry and discovery.</p>

              <a href="#">

                <p class="text-decoration-underline text-white m-0 mt-2">More info</p>

              </a>

            </div>

          </div>

        </div>

        <div class="col-md-6 text-center">

          <div class="product-item position-relative bg-black overflow-hidden">

            <img src="images/facility3.png" class="post-image img-fluid"  alt="img">

            <div class="product-description position-absolute top-50 start-50 translate-middle p-3">

              <h3 class="mb-2 display-6 text-white">Library</h3>

              <p class="product-paragraph d-none d-lg-block m-0 text-white">A resource center that provides books, references, and digital materials to support research, study, and learning.</p>

              <a href="#">

                <p class="text-decoration-underline text-white m-0 mt-2">More info</p>

              </a>

            </div>

          </div>

        </div>

        <div class="col-md-6 text-center">

          <div class="product-item position-relative bg-black overflow-hidden">

            <img src="images/facility4.png" class="post-image img-fluid"  alt="img">

            <div class="product-description position-absolute top-50 start-50 translate-middle p-3">

              <h3 class="mb-2 display-6 text-white">Computer Lab</h3>

              <p class="product-paragraph d-none d-lg-block m-0 text-white">A technology-driven workspace with computers and software for digital learning, programming, and research activities.</p>

              <a href="#">

                <p class="text-decoration-underline text-white m-0 mt-2">More info</p>

              </a>

            </div>

          </div>

        </div>

      </div>

    </div>

  </section>



<section id="events">

  <div class="container my-5">

    <h2 class="display-5 text-center fw-semibold mb-4">Upcoming Events</h2>

    <div class="row g-4 justify-content-center">

      <?php

        $sql = "SELECT id, name, description, date, date_from, date_to, start_time, event_type, image

                FROM event 

                WHERE event_type = 'Non-academic' AND status = 'Upcoming' 

                ORDER BY COALESCE(date, date_from) ASC 

                LIMIT 9";

        $result = $conn->query($sql);



        if ($result && $result->num_rows > 0):

          while($row = $result->fetch_assoc()):

            // Handle date

            if (!empty($row['date']) && $row['date'] != "0000-00-00") {

              $eventDate = date("M d, Y", strtotime($row['date']));

              $dateForBadge = $row['date'];

            } elseif (!empty($row['date_from']) && !empty($row['date_to'])) {

              $eventDate = date("M d, Y", strtotime($row['date_from'])) . " - " . date("M d, Y", strtotime($row['date_to']));

              $dateForBadge = $row['date_from'];

            } else {

              $eventDate = "Date to be announced";

              $dateForBadge = null;

            }



            $eventTime = !empty($row['start_time']) ? date("h:i A", strtotime($row['start_time'])) : null;



            // Normalize image path for portability (local/Hostinger)

            $eventImage = !empty($row['image']) ? event_image_src_from_db($row['image']) : null;

            $eventImageFs = $eventImage ? event_image_filesystem_path($eventImage) : null;

      ?>

        <div class="col-lg-4 col-md-6 col-sm-12">

          <div class="card h-100 shadow-sm border-0 rounded-3 overflow-hidden hover-shadow">

            <div class="position-relative">

              <?php if ($eventImage && $eventImageFs && file_exists($eventImageFs)): ?>

                <img src="<?= htmlspecialchars($eventImage) ?>" 

                     class="card-img-top img-fluid" 

                     style="height: 220px; object-fit: cover;" 

                     alt="Event Image">

              <?php else: ?>

                <div class="d-flex align-items-center justify-content-center bg-light text-muted" style="height:220px;">

                  <span>No image available</span>

                </div>

              <?php endif; ?>



              <!-- Date Badge -->

              <div class="position-absolute top-0 end-0 m-2">

                <?php if ($dateForBadge): ?>

                  <div class="bg-success text-white px-3 py-1 rounded-2 text-center shadow-sm">

                    <div class="fw-bold"><?= date("d", strtotime($dateForBadge)) ?></div>

                    <small class="text-uppercase"><?= date("M", strtotime($dateForBadge)) ?></small>

                  </div>

                <?php else: ?>

                  <div class="bg-secondary text-white px-3 py-1 rounded-2 shadow-sm">

                    <small>TBA</small>

                  </div>

                <?php endif; ?>

              </div>

            </div>



            <div class="card-body p-4">

              <small class="text-muted d-block mb-1">

                Event - <?= $eventDate ?><?= $eventTime ? " | $eventTime" : "" ?>

              </small>

              <h5 class="card-title text-dark fw-bold mb-2">

                <a href="event_details.php?id=<?= (int)$row['id'] ?>" class="text-decoration-none text-success">

                  <?= htmlspecialchars($row['name']) ?>

                </a>

              </h5>

              <?php if (!empty($row['description'])): ?>

                <p class="card-text text-muted small mb-0" 

                   style="overflow:hidden; text-overflow:ellipsis; display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical;">

                  <?= htmlspecialchars($row['description']) ?>

                </p>

              <?php endif; ?>

              <div class="mt-3 d-flex justify-content-end">

                <a href="#" onclick="openEventModal(<?= (int)$row['id'] ?>);return false;" class="btn btn-sm btn-success px-3">Learn more</a>

              </div>

            </div>



          </div>

        </div>

      <?php

          endwhile;

        else:

      ?>

        <div class="col-12 text-center py-5">

          <h4 class="text-muted">No upcoming events at this time.</h4>

          <p class="text-muted">Please check back soon for exciting updates!</p>

        </div>

      <?php endif; ?>

    </div>

  </div>

</section>



<!-- Optional Hover Effect -->

<style>

  .hover-shadow:hover {

    transform: translateY(-5px);

    transition: 0.3s ease-in-out;

    box-shadow: 0 8px 20px rgba(0,0,0,0.15) !important;

  }

</style>







  <footer id="footer" class="bg-primary">

    <div class="container padding-medium pb-5">

      <div class="row flex-wrap justify-content-between">

        <div class="col-lg-6 col-md-6 col-sm-6 pb-3 mb-4">

          <div class="footer-menu">

            <a class="navbar-brand" href="home.php">

              <img src="images/footer-logo.png" class="logo img-fluid">

            </a>

            <div class="mt-4 text-white">

              <p>A member of the FEU Group of Schools, FEU Roosevelt brings Far Eastern University's quality education to Metro East through our Marikina campus.</p>

            </div>

            <ul class="social-links d-flex flex-wrap list-unstyled m-0 mt-5">

              <li class="social me-3">

                <a href="#">

                  <svg class="text-white me-1" width="26" height="26">

                    <use xlink:href="#facebook"></use>

                  </svg>

                </a>

              </li>

              <li class="social me-3">

                <a href="#">

                  <svg class="text-white me-1" width="26" height="26">

                    <use xlink:href="#twitter"></use>

                  </svg>

                </a>

              </li>

              <li class="social me-3">

                <a href="#">

                  <svg class="text-white me-1" width="26" height="26">

                    <use xlink:href="#linkedin"></use>

                  </svg>

                </a>

              </li>

              <li class="social me-3">

                <a href="#">

                  <svg class="text-white me-1" width="26" height="26">

                    <use xlink:href="#instagram"></use>

                  </svg>

                </a>

              </li>

              <li class="social me-3">

                <a href="#">

                  <svg class="text-white me-1" width="26" height="26">

                    <use xlink:href="#youtube"></use>

                  </svg>

                </a>

              </li>

            </ul>

          </div>

        </div>

        <div class="col-lg-2 col-md-6 col-sm-6 pb-3">

          <div class="footer-menu">

            <h5 class="text-white widget-title pb-2 fw-semibold">Quick Links</h5>

            <ul class="menu-list d-flex flex-column list-unstyled">

              <li class="pb-2 text-white">

                <a href="home.php" class="fw-light">Home</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#facilities" class="fw-light">Facilities</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#events" class="fw-light">Events</a>

              </li>

              <li class="pb-2 text-white">

                <a href="login.php" class="fw-light">Login</a>

              </li>

            </ul>

          </div>

        </div>

        <div class="col-lg-2 col-md-6 col-sm-6  pb-3">

          <div class="footer-menu">

            <h5 class="text-white widget-title pb-2 fw-semibold">Programs</h5>

            <ul class="menu-list d-flex flex-column list-unstyled">

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Information Technology</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Business Administration</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Multi-media Arts</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Courses</a>

              </li>

            </ul>

          </div>

        </div>

        <div class="col-lg-2 col-md-6 col-sm-6 pb-3">

          <div class="footer-menu">

            <h6 class="text-white widget-title pb-2 fw-semibold">Contact</h6>

            <ul class="menu-list d-flex flex-column list-unstyled">

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Marikina Campus</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Admission</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Contact Us</a>

              </li>

              <li class="pb-2 text-white">

                <a href="#" class="fw-light">Visit Us</a>

              </li>

            </ul>

          </div>

        </div>

      </div>

    </div>

    <hr class="text-white">

    <div class="container">

      <div class="footer-bottom d-md-flex justify-content-between py-4">

        <p class="text-white mb-0">© 2025 FEU Roosevelt Marikina - All rights reserved</p>

      </div>

    </div>

  </footer>



  <!-- Video Popup -->

  <div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"

    aria-hidden="true">

    <div class="modal-dialog" role="document">

      <div class="modal-content">

        <div class="modal-body">

          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">

            <svg class="bi" width="40" height="40">

              <use xlink:href="#close-sharp"></use>

            </svg>

          </button>

          <div class="ratio ratio-16x9">

            <iframe class="embed-responsive-item" src="" id="video" allowscriptaccess="always"

              allow="autoplay"></iframe>

          </div>

        </div>

      </div>

    </div>

  </div>



  <script src="js/jquery-1.11.0.min.js"></script>

  <script type="text/javascript" src="js/bootstrap.bundle.min.js"></script>

  <script type="text/javascript" src="js/plugins.js"></script>

  <script src="https://cdn.jsdelivr.net/npm/swiper/swiper-bundle.min.js"></script>

  <script type="text/javascript" src="js/script.js"></script>

  <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>



  <style>

    .feu-text-green { color: #006747; }

    .campus-card { transition: transform 0.3s ease; }

    .campus-card:hover { transform: translateY(-5px); }

  </style>



</body>

</html>