<?php /* Reusable booking details modal. Include once per page. */ ?>
<div id="booking-detail-modal" class="hidden fixed inset-0 z-[1000]">
  <div class="absolute inset-0 bg-black/50" onclick="closeBookingModal()" aria-hidden="true"></div>
  <div class="absolute inset-0 p-4 sm:p-6 flex items-center justify-center">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl h-[85vh] flex flex-col">
      <div class="flex items-center justify-between px-4 py-3 border-b">
        <h3 class="text-lg font-semibold text-green-700">Booking Details</h3>
        <div class="flex items-center gap-2">
          <button type="button" class="px-3 py-1.5 rounded bg-gray-700 text-white hover:bg-gray-800 text-sm" onclick="printBookingModal()" aria-label="Print booking">
            Print
          </button>
          <button type="button" class="px-3 py-1.5 rounded bg-gray-200 hover:bg-gray-300 text-sm" onclick="closeBookingModal()" aria-label="Close modal">Close</button>
        </div>
      </div>
      <div class="flex-1">
        <iframe title="Booking detail content" class="w-full h-full" src="about:blank" aria-label="Booking details"></iframe>
      </div>
    </div>
  </div>
  <span class="sr-only" role="status" aria-live="polite">Booking details modal</span>
  <span class="sr-only" id="booking-modal-desc">Displays booking information and requester details</span>
</div>


