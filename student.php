<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Student Portal - vumpIT</title>
    <link rel="stylesheet" href="css/student.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap"
      rel="stylesheet"
    />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    
    <!-- 🔴 NEW: Socket.IO for WebSocket real-time support -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/socket.io/4.5.4/socket.io.min.js"></script>
  </head>
  <body
    style="
      background: url('elements/background-green.png') center center / cover
        no-repeat fixed;
    "
  >
    <!-- Logout Confirmation Modal -->
    <div id="logoutModal" class="modal">
      <div class="modal-content logout-modal">
        <div class="logout-modal-header">
          <h2 class="logout-modal-title">
            <div class="logout-modal-title-icon">
              <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
              </svg>
            </div>
            Confirm Logout
          </h2>
          <button class="logout-close-btn" id="closeLogoutModalBtn">
            &times;
          </button>
        </div>
        <div class="logout-modal-body-wrapper">
          <div class="logout-modal-body">
            <div class="logout-icon-large">
              <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
              </svg>
            </div>
            <p class="logout-main-text">Ready to leave?</p>
            <p class="logout-sub-text">
              You will be redirected to the home page.
            </p>
          </div>
          <div class="logout-modal-actions">
            <button class="btn btn-cancel-logout" id="cancelLogoutBtn">
              <svg
                class="btn-icon-small"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
              </svg>
              Stay
            </button>
            <button class="btn btn-confirm-logout" id="confirmLogoutBtn">
              <svg
                class="btn-icon-small"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
              </svg>
              Log Out
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Success Notification Modal -->
    <div id="successModal" class="modal notification-modal">
      <div class="modal-content notification-content success-notification">
        <div class="notification-icon success-icon">
          <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <polyline points="20 6 9 17 4 12"></polyline>
          </svg>
        </div>
        <h3 class="notification-title" id="successTitle">Success!</h3>
        <p class="notification-message" id="successMessage">
          Data saved successfully.
        </p>
        <button class="btn btn-notification-ok" id="successOkBtn">OK</button>
      </div>
    </div>

    <!-- Error Notification Modal -->
    <div id="errorModal" class="modal notification-modal">
      <div class="modal-content notification-content error-notification">
        <div class="notification-icon error-icon">
          <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
        </div>
        <h3 class="notification-title" id="errorTitle">Error!</h3>
        <p class="notification-message" id="errorMessage">An error occurred.</p>
        <button class="btn btn-notification-ok" id="errorOkBtn">OK</button>
      </div>
    </div>

    <!-- Device Connection Modal -->
    <div id="deviceConnectionModal" class="modal notification-modal">
      <div
        class="modal-content notification-content device-connection-notification"
      >
        <div class="notification-icon device-icon">
          <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
            <line x1="12" y1="18" x2="12.01" y2="18"></line>
          </svg>
        </div>
        <h3 class="notification-title" id="deviceConnectionTitle">
          Device Ready
        </h3>
        <p class="notification-message" id="deviceConnectionMessage">
          Wearable device is connected and ready to use.
        </p>
        <button class="btn btn-notification-ok" id="deviceConnectionOkBtn">
          OK
        </button>
      </div>
    </div>

    <!-- Device Disconnected Warning Modal -->
    <div id="deviceDisconnectedModal" class="modal notification-modal">
      <div class="modal-content notification-content warning-notification">
        <div class="notification-icon warning-icon-notif">
          <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <path
              d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"
            ></path>
            <line x1="12" y1="9" x2="12" y2="13"></line>
            <line x1="12" y1="17" x2="12.01" y2="17"></line>
          </svg>
        </div>
        <h3 class="notification-title" id="deviceDisconnectedTitle">
          Device Disconnected!
        </h3>
        <p class="notification-message" id="deviceDisconnectedMessage">
          The wearable device has been disconnected. Please reconnect to
          continue.
        </p>
        <button
          class="btn btn-notification-ok btn-warning-notif"
          id="deviceDisconnectedOkBtn"
        >
          OK
        </button>
      </div>
    </div>

    <!-- History Modal for BMI -->
    <div id="bmiHistoryModal" class="modal">
      <div class="modal-content history-modal">
        <div class="history-modal-header">
          <h2>BMI History</h2>
          <button class="history-close-btn" id="closeBmiHistoryBtn">
            &times;
          </button>
        </div>
        <div class="history-modal-body">
          <div class="chart-container-modal">
            <canvas id="bmiChartModal"></canvas>
          </div>
          <div class="history-table-container">
            <table class="history-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Height</th>
                  <th>Weight</th>
                  <th>BMI</th>
                  <th>Rating</th>
                </tr>
              </thead>
              <tbody id="bmiHistoryTableModal">
                <tr>
                  <td colspan="5" class="no-data">No history available</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- History Modal for Jump -->
    <div id="jumpHistoryModal" class="modal">
      <div class="modal-content history-modal">
        <div class="history-modal-header">
          <h2>Vertical Jump History</h2>
          <button class="history-close-btn" id="closeJumpHistoryBtn">
            &times;
          </button>
        </div>
        <div class="history-modal-body">
          <div class="chart-container-modal">
            <canvas id="jumpChartModal"></canvas>
          </div>
          <div class="history-table-container">
            <table class="history-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Standing Reach</th>
                  <th>Jump Reach</th>
                  <th>Vertical Jump</th>
                  <th>Rating</th>
                </tr>
              </thead>
              <tbody id="jumpHistoryTableModal">
                <tr>
                  <td colspan="5" class="no-data">No history available</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Training Recommendations Section -->
          <div class="recommendations-section" id="recommendationsSection">
            <div class="recommendations-header-inline">
              <svg
                class="recommendations-icon"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <path
                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2z"
                ></path>
              </svg>
              <h3>Training Recommendations</h3>
            </div>
            <div id="recommendationsContent">
              <!-- Content will be populated dynamically -->
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Cancel Confirmation Modal -->
    <div id="cancelConfirmationModal" class="modal">
      <div class="modal-content logout-modal">
        <div class="logout-modal-header">
          <h2 class="logout-modal-title">
            <div class="logout-modal-title-icon warning-icon"></div>
            CANCEL MEASUREMENT?
          </h2>
        </div>
        <div class="logout-modal-body-wrapper">
          <div class="logout-modal-body">
            <div class="logout-icon-large warning-icon-large">
              <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.5"
              >
                <path
                  d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"
                ></path>
              </svg>
              <span class="warning-exclamation-large">!</span>
            </div>
            <p class="logout-main-text">Are you sure?</p>
            <p class="logout-sub-text">
              All current measurement data will be lost.
            </p>
          </div>
          <div class="logout-modal-actions">
            <button class="btn btn-cancel-logout" id="cancelAbort">NO</button>
            <button
              class="btn btn-confirm-logout btn-warning"
              id="confirmCancel"
            >
              YES
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Weight Measurement Modal -->
    <div id="weightMeasurementModal" class="modal measurement-modal">
      <div class="modal-content measurement-content">
        <button class="cancel-measurement-btn" id="cancelWeightMeasurement" onclick="showCancelConfirmation()">
          CANCEL
        </button>
        <div class="measurement-header">
          <h2>WEIGHT MEASUREMENT</h2>
        </div>
        <div class="measurement-body">
          <div class="measurement-instruction-detailed">
            <h3>STEP ONTO PLATFORM TO MEASURE WEIGHT</h3>
          </div>
          <div class="measurement-visual">
            <div class="silhouette-container">
              <img
                src="elements/weightmeasurement.png"
                alt="Standing on platform"
                class="silhouette-image"
              />
            </div>
          </div>
          <button class="btn-measurement-action" onclick="startWeightMeasurement()">
            CONTINUE
          </button>
        </div>
      </div>
    </div>

    <!-- Measuring Weight Modal (AUTOMATIC) -->
    <div id="measuringWeightModal" class="modal measurement-modal">
      <div class="modal-content measurement-content">
        <div class="measurement-header">
          <h2 id="weightMeasurementStatus">MEASURING WEIGHT...</h2>
        </div>
        <div class="measurement-body">
          <div class="measurement-display">
            <div class="measurement-value-box">
              <span id="weightValue">--</span>
              <span class="measurement-unit">KG</span>
            </div>
          </div>
          <div class="measurement-status-indicator" id="weightStatusIndicator">
            <svg class="spinner" viewBox="0 0 50 50">
              <circle
                class="path"
                cx="25"
                cy="25"
                r="20"
                fill="none"
                stroke-width="5"
              ></circle>
            </svg>
            <p>Measuring...</p>
          </div>
          <button class="btn-restart" id="restartWeightMeasurement">
            <svg
              class="restart-icon"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path
                d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"
              ></path>
              <path d="M21 3v5h-5"></path>
              <path
                d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"
              ></path>
              <path d="M3 21v-5h5"></path>
            </svg>
            RESTART
          </button>
          <button
            class="btn-measurement-action"
            id="continueFromWeight"
            style="display: none"
          >
            CONTINUE
          </button>
        </div>
      </div>
    </div>

    <!-- Get Wearable Device Modal -->
    <div id="wearableDeviceModal" class="modal measurement-modal">
      <div class="modal-content measurement-content">
        <div class="measurement-header">
          <h2>GET AND WEAR THE WEARABLE DEVICE</h2>
        </div>
        <div class="measurement-body">
          <div class="measurement-visual-large">
            <div class="device-image-container">
              <img
                src="elements/handglove.png"
                alt="Wearable Device"
                class="device-image"
              />
            </div>
          </div>
          <button class="btn-measurement-action" onclick="continueFromWearable()">
            CONTINUE
          </button>
        </div>
      </div>
    </div>

    <!-- Height Instruction Modal -->
    <div id="heightInstructionModal" class="modal measurement-modal">
      <div class="modal-content measurement-content">
        <div class="measurement-header">
          <h2>HEIGHT MEASUREMENT</h2>
        </div>
        <div class="measurement-body">
          <div class="measurement-instruction-detailed">
            <h3>
              PLACE YOUR HAND WEARING THE DEVICE ON YOUR HEAD AND HOLD STILL FOR
              3 SECONDS AFTER CLICKING "CONTINUE"
            </h3>
          </div>
          <div class="measurement-visual">
            <div class="silhouette-container">
              <img
                src="elements/heightmeasurement.png"
                alt="Height measurement"
                class="silhouette-image"
              />
            </div>
          </div>
          <button class="btn-measurement-action" onclick="startHeightMeasurement()">
            CONTINUE
          </button>
        </div>
      </div>
    </div>

    <!-- Measuring Height Modal (AUTOMATIC) -->
    <div id="measuringHeightModal" class="modal measurement-modal">
      <div class="modal-content measurement-content">
        <div class="measurement-header">
          <h2 id="heightMeasurementStatus">MEASURING HEIGHT...</h2>
        </div>
        <div class="measurement-body">
          <div class="measurement-display">
            <div class="measurement-value-box">
              <span id="heightValue">--</span>
              <span class="measurement-unit">CM</span>
            </div>
          </div>
          <div class="measurement-status-indicator" id="heightStatusIndicator">
            <svg class="spinner" viewBox="0 0 50 50">
              <circle
                class="path"
                cx="25"
                cy="25"
                r="20"
                fill="none"
                stroke-width="5"
              ></circle>
            </svg>
            <p>Measuring...</p>
          </div>
          <button class="btn-restart" id="restartHeightMeasurement">
            <svg
              class="restart-icon"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path
                d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"
              ></path>
              <path d="M21 3v5h-5"></path>
              <path
                d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"
              ></path>
              <path d="M3 21v-5h5"></path>
            </svg>
            RESTART
          </button>
          <button
            class="btn-measurement-action"
            id="continueFromHeight"
            style="display: none"
          >
            CONTINUE
          </button>
        </div>
      </div>
    </div><!-- BMI Result Modal -->
    <div id="bmiResultModal" class="modal measurement-modal">
      <div class="modal-content measurement-content">
        <div class="measurement-header">
          <h2>BMI RESULT</h2>
          <p class="result-date" id="bmiResultDate">Loading...</p>
        </div>
        <div class="measurement-body">
          <div class="result-summary">
            <div class="result-row">
              <div class="result-item">
                <h4>HEIGHT</h4>
                <div class="result-value-display">
                  <span id="bmiResultHeight">--</span>
                  <span class="result-unit">cm</span>
                </div>
              </div>
              <div class="result-item">
                <h4>WEIGHT</h4>
                <div class="result-value-display">
                  <span id="bmiResultWeight">--</span>
                  <span class="result-unit">kg</span>
                </div>
              </div>
            </div>
            <div class="result-main">
              <div class="result-main-item">
                <h4>BMI</h4>
                <div class="result-value-display-large">
                  <span id="bmiResultValue">--</span>
                </div>
              </div>
              <div class="result-main-item">
                <h4>RATING</h4>
                <div class="result-value-display-large">
                  <span id="bmiResultRating">--</span>
                </div>
              </div>
            </div>
          </div>
          <div class="measurement-question">
            <p>Proceed to Jump Measurement?</p>
            <div class="question-buttons">
              <button class="btn-question-yes" id="proceedToJump">YES</button>
              <button class="btn-question-no" id="skipJump">NO</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Standing Reach Instruction Modal -->
    <div id="standingReachInstructionModal" class="modal measurement-modal">
      <div class="modal-content measurement-content">
        <button class="cancel-measurement-btn" id="cancelStandingReachMeasurement" onclick="showCancelConfirmation()">
          CANCEL
        </button>
        <div class="measurement-header">
          <h2>STANDING REACH MEASUREMENT</h2>
        </div>
        <div class="measurement-body">
          <div class="measurement-instruction-detailed">
            <h3>
              RAISE THE HAND WEARING THE DEVICE STRAIGHT UPWARD AND HOLD STILL
              FOR 3 SECONDS AFTER CLICKING 'CONTINUE'
            </h3>
          </div>
          <div class="measurement-visual">
            <div class="silhouette-container">
              <img
                src="elements/standingreachmeasurement.png"
                alt="Standing reach"
                class="silhouette-image"
              />
            </div>
          </div>
          <button
            class="btn-measurement-action"
            onclick="startStandingReachMeasurement()"
          >
            CONTINUE
          </button>
        </div>
      </div>
    </div>

    <!-- Measuring Standing Reach Modal (AUTOMATIC) -->
    <div id="measuringStandingReachModal" class="modal measurement-modal">
      <div class="modal-content measurement-content">
        <div class="measurement-header">
          <h2 id="standingReachMeasurementStatus">
            MEASURING STANDING REACH HEIGHT...
          </h2>
        </div>
        <div class="measurement-body">
          <div class="measurement-display">
            <div class="measurement-value-box">
              <span id="standingReachValue">--</span>
              <span class="measurement-unit">CM</span>
            </div>
          </div>
          <div
            class="measurement-status-indicator"
            id="standingReachStatusIndicator"
          >
            <svg class="spinner" viewBox="0 0 50 50">
              <circle
                class="path"
                cx="25"
                cy="25"
                r="20"
                fill="none"
                stroke-width="5"
              ></circle>
            </svg>
            <p>Measuring...</p>
          </div>
          <button class="btn-restart" id="restartStandingReachMeasurement">
            <svg
              class="restart-icon"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path
                d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"
              ></path>
              <path d="M21 3v5h-5"></path>
              <path
                d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"
              ></path>
              <path d="M3 21v-5h5"></path>
            </svg>
            RESTART
          </button>
          <button
            class="btn-measurement-action"
            id="continueFromStandingReach"
            style="display: none"
          >
            CONTINUE
          </button>
        </div>
      </div>
    </div>

    <!-- Jump Instruction Video Modal -->
    <div id="jumpInstructionModal" class="modal measurement-modal">
      <div class="modal-content measurement-content-large">
        <div class="measurement-header">
          <h2>VERTICAL JUMP INSTRUCTION</h2>
        </div>
        <div class="measurement-body">
          <div class="video-container">
            <video id="jumpInstructionVideo" class="instruction-video" controls>
              <source src="elements/jumptutorial.mp4" type="video/mp4" />
              Your browser does not support the video tag.
            </video>
          </div>
          <div class="video-buttons">
            <button class="btn-video-action btn-play" onclick="playJumpVideo()">
              PLAY
            </button>
            <button class="btn-video-action btn-skip" onclick="skipJumpVideo()">
              SKIP
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Get Ready to Jump Modal -->
    <div id="getReadyJumpModal" class="modal measurement-modal">
      <div class="modal-content measurement-content">
        <div class="measurement-header">
          <h2>GET READY TO</h2>
        </div>
        <div class="measurement-body">
          <div class="measurement-visual">
            <div class="silhouette-container">
              <img
                src="elements/preparetojump.png"
                alt="Ready position"
                class="silhouette-image"
              />
            </div>
          </div>
          <div class="ready-status">
            <p id="readyStatusText">Preparing next action...</p>
          </div>
          <button
            class="btn-measurement-action btn-start-jump"
            onclick="startJumpReachMeasurement()"
          >
            <svg class="play-icon" viewBox="0 0 24 24" fill="currentColor">
              <circle
                cx="12"
                cy="12"
                r="10"
                stroke="currentColor"
                stroke-width="2"
                fill="none"
              ></circle>
              <polygon points="10,8 16,12 10,16" fill="currentColor"></polygon>
            </svg>
            Start
          </button>
        </div>
      </div>
    </div>

    <!-- Jump Ready Countdown Modal -->
    <div id="jumpReadyCountdownModal" class="modal measurement-modal">
      <div class="modal-content measurement-content">
        <div class="measurement-header">
          <h2>READY</h2>
        </div>
        <div class="measurement-body">
          <div class="measurement-visual">
            <div class="silhouette-container">
              <img
                src="elements/readytojump.png"
                alt="Ready position"
                class="silhouette-image"
              />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Jump Now Modal (AUTOMATIC) -->
    <div id="jumpNowModal" class="modal measurement-modal">
      <div class="modal-content measurement-content">
        <div class="measurement-header">
          <h2>JUMP!</h2>
        </div>
        <div class="measurement-body">
          <div class="measurement-visual">
            <div class="silhouette-container">
              <img
                src="elements/jumping.png"
                alt="Jumping"
                class="silhouette-image"
              />
            </div>
          </div>
          <div class="measurement-status-indicator" id="jumpStatusIndicator">
            <svg class="spinner" viewBox="0 0 50 50">
              <circle
                class="path"
                cx="25"
                cy="25"
                r="20"
                fill="none"
                stroke-width="5"
              ></circle>
            </svg>
            <p>Measuring jump...</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Jump Result Modal -->
    <div id="jumpResultModal" class="modal measurement-modal">
      <div class="modal-content measurement-content">
        <div class="measurement-header">
          <h2>JUMP RESULT</h2>
          <p class="result-date" id="jumpResultDate">Loading...</p>
        </div>
        <div class="measurement-body">
          <div class="result-summary">
            <div class="result-row">
              <div class="result-item">
                <h4>STANDING REACH HEIGHT</h4>
                <div class="result-value-display">
                  <span id="jumpResultStandingReach">--</span>
                  <span class="result-unit">cm</span>
                </div>
              </div>
              <div class="result-item">
                <h4>JUMP REACH HEIGHT</h4>
                <div class="result-value-display">
                  <span id="jumpResultJumpReach">--</span>
                  <span class="result-unit">cm</span>
                </div>
              </div>
            </div>
            <div class="result-main">
              <div class="result-main-item">
                <h4>JUMP HEIGHT</h4>
                <div class="result-value-display-large">
                  <span id="jumpResultHeight">--</span>
                  <span class="result-unit-small">cm</span>
                </div>
              </div>
              <div class="result-main-item">
                <h4>RATING</h4>
                <div class="result-value-display-large">
                  <span id="jumpResultRating">--</span>
                </div>
              </div>
            </div>
          </div>
          <div class="measurement-question">
            <p>Another Trial?</p>
            <div class="question-buttons">
              <button class="btn-question-yes" id="anotherJumpTrial">
                YES
              </button>
              <button class="btn-question-no" id="finishJump">NO</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div id="mainContent">
      <!-- Header -->
      <header class="header">
        <div class="header-left">
          <img
            src="elements/LOGO.png"
            alt="vumpIT Logo"
            class="logo"
            style="width: 150px; height: 80px; object-fit: contain"
          />
        </div>
        <div class="header-right">
          <button class="logout-btn" id="logoutBtn" type="button">
            <svg
              class="logout-icon"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
              <polyline points="16 17 21 12 16 7"></polyline>
              <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            Logout
          </button>
        </div>
      </header>

      <!-- Main Profile Content -->
      <div class="profile-container">
        <!-- Left Profile Section -->
        <div class="profile-left">
          <div class="profile-header-card">
            <h1 class="profile-title">PROFILE</h1>
          </div>

          <div class="profile-info-section">
            <h2 class="profile-name" id="profileName">Loading...</h2>
            <p class="profile-role" id="profileRole">Student</p>
            <hr class="profile-divider" />

            <div class="profile-details">
              <div class="profile-detail-row">
                <span class="profile-label">User ID:</span>
                <span class="profile-value" id="profileUserId">--</span>
              </div>
              <div class="profile-detail-row">
                <span class="profile-label">Coach:</span>
                <span class="profile-value" id="profileCoach">--</span>
              </div>
              <div class="profile-detail-row">
                <span class="profile-label">Sport:</span>
                <span class="profile-value" id="profileSport">--</span>
              </div>
              <div class="profile-detail-row">
                <span class="profile-label">Gender:</span>
                <span class="profile-value" id="profileGender">--</span>
              </div>
              <div class="profile-detail-row">
                <span class="profile-label">College:</span>
                <span class="profile-value" id="profileCollege">--</span>
              </div>
              <div class="profile-detail-row">
                <span class="profile-label">Course:</span>
                <span class="profile-value" id="profileCourse">--</span>
              </div>
              <div class="profile-detail-row">
                <span class="profile-label">Year:</span>
                <span class="profile-value" id="profileYear">--</span>
              </div>
              <div class="profile-detail-row">
                <span class="profile-label">Section:</span>
                <span class="profile-value" id="profileSection">--</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Right Statistics Section -->
        <div class="profile-right">
          <!-- BMI Statistics Card -->
          <div class="stats-card bmi-card">
            <h2 class="stats-title">BMI STATISTICS</h2>
            <p class="stats-update">
              Last updated: <span id="bmiUpdateDate">N/A</span>
            </p>

            <div class="stats-grid">
              <div class="stat-row">
                <span class="stat-label">Height:</span>
                <span class="stat-value" id="statHeight">--</span>
              </div>
              <div class="stat-row">
                <span class="stat-label">Weight:</span>
                <span class="stat-value" id="statWeight">--</span>
              </div>
              <div class="stat-row">
                <span class="stat-label">BMI:</span>
                <span class="stat-value" id="statBMI">--</span>
              </div>
              <div class="stat-row">
                <span class="stat-label">RATING:</span>
                <span class="stat-value stat-rating" id="statBMIRating"
                  >--</span
                >
              </div>
            </div>

            <button class="btn-view-history" id="viewBmiHistory">
              View History
            </button>
          </div>

          <!-- Jump Height Statistics Card -->
          <div class="stats-card jump-card">
            <h2 class="stats-title">JUMP STATISTICS</h2>
            <p class="stats-update">
              Last updated: <span id="jumpUpdateDate">N/A</span>
            </p>

            <div class="stats-grid">
              <div class="stat-row">
                <span class="stat-label">Standing Reach Height:</span>
                <span class="stat-value" id="statStandingReach">--</span>
              </div>
              <div class="stat-row">
                <span class="stat-label">Jump Reach Height:</span>
                <span class="stat-value" id="statJumpReach">--</span>
              </div>
              <div class="stat-row">
                <span class="stat-label">Vertical Jump:</span>
                <span class="stat-value" id="statVerticalJump">--</span>
              </div>
              <div class="stat-row">
                <span class="stat-label">RATING:</span>
                <span class="stat-value stat-rating" id="statJumpRating"
                  >--</span
                >
              </div>
            </div>

            <button class="btn-view-history" id="viewJumpHistory">
              View History
            </button>
          </div>

          <!-- START Button -->
          <button class="btn-start" id="startButton">
            <svg class="play-icon" viewBox="0 0 24 24" fill="currentColor">
              <circle
                cx="12"
                cy="12"
                r="10"
                stroke="currentColor"
                stroke-width="2"
                fill="none"
              ></circle>
              <polygon points="10,8 16,12 10,16" fill="currentColor"></polygon>
            </svg>
            START
          </button>
        </div>
      </div>
    </div><!-- 🔴 CRITICAL: JAVASCRIPT FILES MUST LOAD IN THIS EXACT ORDER -->
    
    <script>
      console.log('====================================================================');
      console.log('🚀 VumpIT Student Portal - REAL-TIME SENSOR INTEGRATION');
      console.log('====================================================================');
      console.log('📡 Loading JavaScript modules...');
      console.log('');
      console.log('⚠️  IMPORTANT NOTES:');
      console.log('   1. Ensure uwb_server.py is running on port 5000');
      console.log('   2. Ensure sensor_ingest.py is running on port 5001');
      console.log('   3. Update IP addresses in sensor_realtime.js and student.js');
      console.log('   4. Open browser console (F12) to see live sensor data');
      console.log('');
      console.log('🔴 LIVE MODE: All measurements will use REAL sensor data');
      console.log('   - Weight: From HX711 load cell via ESP32');
      console.log('   - Height: From UWB trilateration (z-coordinate)');
      console.log('   - Standing Reach: From UWB positioning');
      console.log('   - Jump Reach: From UWB peak detection');
      console.log('');
      console.log('📊 Data Flow:');
      console.log('   ESP32 → uwb_server.py → sensor_ingest.py → MariaDB');
      console.log('   MariaDB ← sensor_data.php ← sensor_realtime.js ← student.js ← UI');
      console.log('');
      console.log('====================================================================');
    </script>
    
    <!-- 1️⃣ FIRST: Load data management utilities -->
    <script src="js/data.js"></script>
    <script>
      console.log('✅ 1/3 - data.js loaded');
    </script>
    
    <!-- 2️⃣ SECOND: Load real-time sensor client (REST + WebSocket) -->
    <script src="js/sensor_realtime.js"></script>
    <script>
      console.log('✅ 2/3 - sensor_realtime.js loaded');
      
      // Verify sensor client is available
      if (typeof window.SensorClient !== 'undefined') {
        console.log('   ✅ SensorClient class available');
        console.log('   ✅ REST polling support: ENABLED');
        console.log('   ✅ WebSocket support: ENABLED');
      } else {
        console.error('   ❌ SensorClient class NOT FOUND!');
        console.error('   ❌ Check if sensor_realtime.js loaded correctly');
      }
    </script>
    
    <!-- 3️⃣ THIRD: Load main student portal logic (with live sensor integration) -->
    <script src="js/student.js"></script>
    <script>
      console.log('✅ 3/3 - student.js loaded');
      console.log('');
      console.log('====================================================================');
      console.log('🎉 ALL MODULES LOADED SUCCESSFULLY!');
      console.log('====================================================================');
      console.log('');
      console.log('🔴 REAL-TIME SENSOR MODE: ACTIVE');
      console.log('');
      console.log('📋 Quick Start Checklist:');
      console.log('   [ ] Verify services running: sudo systemctl status uwb_server sensor_ingest');
      console.log('   [ ] Check ports: sudo lsof -i :5000 && sudo lsof -i :5001');
      console.log('   [ ] Test endpoints: curl http://localhost:5000/health');
      console.log('   [ ] Send test data: curl -X POST http://localhost:5000/uwb_data -d "weight=65"');
      console.log('   [ ] Login to student portal');
      console.log('   [ ] Click START button');
      console.log('   [ ] Watch console for "📊 LIVE SENSOR DATA:" messages');
      console.log('');
      console.log('🔍 Testing Commands:');
      console.log('');
      console.log('# Set user for measurement');
      console.log('curl -X POST http://localhost:5000/uwb/set_user \\');
      console.log('  -H "Content-Type: application/json" \\');
      console.log('  -d \'{"user_id": "STU001"}\'');
      console.log('');
      console.log('# Send weight measurement');
      console.log('curl -X POST http://localhost:5000/uwb_data -d "weight=68.5"');
      console.log('');
      console.log('# Send UWB position');
      console.log('curl -X POST http://localhost:5000/uwb_data -d "A=1.5&B=1.8&C=2.1"');
      console.log('');
      console.log('# Send both weight and position');
      console.log('curl -X POST http://localhost:5000/uwb_data -d "A=1.5&B=1.8&C=2.1&weight=68.5"');
      console.log('');
      console.log('# Query latest measurement');
      console.log('curl "http://localhost/VUMPIT4/api/sensor_data.php?action=latest&user_id=STU001"');
      console.log('');
      console.log('# Check database');
      console.log('mysql -u root -pVumpit vumpit_db -e "SELECT * FROM sensor_measurements ORDER BY id DESC LIMIT 3;"');
      console.log('');
      console.log('====================================================================');
      console.log('📱 WHAT TO EXPECT:');
      console.log('====================================================================');
      console.log('');
      console.log('1. WEIGHT MEASUREMENT:');
      console.log('   - Student clicks START → Weight modal opens');
      console.log('   - Console shows: "🔴 LIVE sensor reception started"');
      console.log('   - Student steps on scale');
      console.log('   - Console shows: "📊 LIVE SENSOR DATA: {weight: 68.5}"');
      console.log('   - Console shows: "⚖️  LIVE Weight: 68.5 kg"');
      console.log('   - UI updates: Display shows "68.5 KG"');
      console.log('   - Student clicks CONTINUE');
      console.log('');
      console.log('2. HEIGHT MEASUREMENT:');
      console.log('   - Student wears UWB device');
      console.log('   - Student places hand on head');
      console.log('   - Console shows: "📊 LIVE SENSOR DATA: {z: 1.89, height: 189}"');
      console.log('   - Console shows: "📏 LIVE Height: 189 cm"');
      console.log('   - UI updates: Display shows "189 CM"');
      console.log('   - Student clicks CONTINUE');
      console.log('');
      console.log('3. STANDING REACH:');
      console.log('   - Student raises hand straight up');
      console.log('   - Console shows: "📊 LIVE SENSOR DATA: {z: 2.30, height: 230}"');
      console.log('   - Console shows: "🙌 LIVE Standing Reach: 230 cm"');
      console.log('   - UI updates: Display shows "230 CM"');
      console.log('   - Student clicks CONTINUE');
      console.log('');
      console.log('4. JUMP REACH:');
      console.log('   - Countdown: 5, 4, 3, 2, 1...');
      console.log('   - "JUMP!" appears');
      console.log('   - Student jumps as high as possible');
      console.log('   - Console shows: "📊 LIVE SENSOR DATA: {z: 2.82, height: 282}"');
      console.log('   - Console shows: "🦘 LIVE Jump Reach: 282 cm"');
      console.log('   - Console shows: "🦘 Jump Height: 52 cm" (282 - 230)');
      console.log('   - UI updates: Display shows jump results');
      console.log('');
      console.log('====================================================================');
      console.log('🐛 TROUBLESHOOTING:');
      console.log('====================================================================');
      console.log('');
      console.log('❌ Problem: "Sensor client not initialized"');
      console.log('   Solution: Verify sensor_realtime.js is loaded and SensorClient is defined');
      console.log('');
      console.log('❌ Problem: "Failed to connect to sensors"');
      console.log('   Solution: Check uwb_server is running: curl http://localhost:5000/health');
      console.log('');
      console.log('❌ Problem: "No sensor data appearing"');
      console.log('   Solution: Check user is set and send test data (see commands above)');
      console.log('');
      console.log('❌ Problem: "Weight sensor not responding"');
      console.log('   Solution: Verify ESP32 is sending to correct IP and port 5000');
      console.log('');
      console.log('❌ Problem: "UWB coordinates not updating"');
      console.log('   Solution: Check ESP32 UWB code serverName matches Pi IP');
      console.log('');
      console.log('❌ Problem: "WebSocket not connecting"');
      console.log('   Solution: Check firewall allows port 5001: sudo ufw allow 5001');
      console.log('');
      console.log('====================================================================');
      console.log('📚 CONFIGURATION FILES TO CHECK:');
      console.log('====================================================================');
      console.log('');
      console.log('1. sensor_services/.env');
      console.log('   - Update: API_BASE_URL, UWB_ENDPOINT with your Pi IP');
      console.log('   - Update: DB_PASSWORD if different');
      console.log('');
      console.log('2. js/sensor_realtime.js (line ~10)');
      console.log('   - Update: FLASK_API_BASE, WEBSOCKET_URL with your Pi IP');
      console.log('');
      console.log('3. js/student.js (line ~45)');
      console.log('   - Update: UWB_SERVER, INGEST_API with your Pi IP');
      console.log('');
      console.log('4. ESP32 Code');
      console.log('   - UWB_tag_3_anchors.txt: Update serverName to Pi IP:5000');
      console.log('   - ESP32_weight.txt: Update serverName to Pi IP:5000');
      console.log('');
      console.log('====================================================================');
      console.log('🎯 SUCCESS INDICATORS:');
      console.log('====================================================================');
      console.log('');
      console.log('✅ Services running: systemctl status shows "active (running)"');
      console.log('✅ Ports open: lsof shows Python processes on 5000 and 5001');
      console.log('✅ Health checks: curl endpoints return {"status": "healthy"}');
      console.log('✅ Test data flows: curl POST → data appears in database');
      console.log('✅ Browser console: Shows "LIVE SENSOR MODE ACTIVE"');
      console.log('✅ Live updates: Console shows "📊 LIVE SENSOR DATA:" messages');
      console.log('✅ UI updates: Weight/height displays show REAL values');
      console.log('✅ Database saves: Measurements appear in sensor_measurements table');
      console.log('');
      console.log('====================================================================');
      console.log('🚀 READY TO MEASURE WITH LIVE SENSORS!');
      console.log('====================================================================');
      console.log('');
      console.log('Press F12 to keep this console open and watch live data flow!');
      console.log('');
    </script>

  </body>
</html>