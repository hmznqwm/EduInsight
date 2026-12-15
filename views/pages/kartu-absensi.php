              <div id="view-kartu-absensi" class="view-section animate-fade-in">
                  <h2 class="mb-4 text-base font-bold text-gray-800 dark:text-gray-100" id="kartuAbsensiHeading">Kartu Absensi</h2>
                  <div id="kartuAbsensiContainer"></div>
              </div>
              <style media="print">
                body:has(#view-kartu-absensi.active) :is(#sidebar, #mobileOverlay, #mainContent > header, #kartuAbsensiHeading, .kartu-siswa-actions) {
                    display: none !important;
                }
                body:has(#view-kartu-absensi.active) :is(#dashboardContainer, #mainContent, #mainContentArea) {
                    display: block !important;
                    height: auto !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    overflow: visible !important;
                    background: #fff !important;
                }
                #view-kartu-absensi.active #kartuAbsensiContainer {
                    width: 85.6mm !important;
                    overflow: visible;
                }
                #view-kartu-absensi.active :is(.kartu-landscape, .kartu-back) {
                    width: 100% !important;
                    height: 53.98mm !important;
                    max-width: 100% !important;
                    box-shadow: none !important;
                    print-color-adjust: exact;
                    break-inside: avoid;
                }
              </style>
