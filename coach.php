<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Coach Portal - vumpIT</title>
    <link rel="stylesheet" href="css/coach.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
  </head>
  <body
    style="
      background: url('elements/BACKGROUND.png') center center / cover no-repeat
        fixed;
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
          Operation completed successfully.
        </p>
        <button
          class="btn btn-notification-ok"
          id="successOkBtn"
          style="display: flex; justify-content: center; align-items: center"
        >
          OK
        </button>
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

    <!-- Confirmation Modal (for deletions) -->
    <div id="confirmModal" class="modal notification-modal">
      <div class="modal-content notification-content confirm-notification">
        <div class="notification-icon confirm-icon">
          <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.5"
            stroke-linecap="round"
            stroke-linejoin="round"
          >
            <path
              d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"
            ></path>
            <line x1="12" y1="9" x2="12" y2="13"></line>
            <line x1="12" y1="17" x2="12.01" y2="17"></line>
          </svg>
        </div>
        <h3 class="notification-title" id="confirmTitle">Confirm Action</h3>
        <p class="notification-message" id="confirmMessage">Are you sure?</p>
        <div class="notification-actions">
          <button class="btn btn-cancel" id="confirmCancelBtn">Cancel</button>
          <button class="btn btn-confirm-danger" id="confirmYesBtn">
            Yes, Delete
          </button>
        </div>
      </div>
    </div>

    <!-- Chart Data Modal -->
    <div id="chartDataModal" class="modal">
      <div class="modal-content chart-data-modal">
        <div class="modal-header-green">
          <div class="modal-header-content">
            <img
              src="elements/LOGO.png"
              alt="vumpIT Logo"
              class="logo"
              style="width: 150px; height: 80px; object-fit: contain"
            />
          </div>
          <button class="modal-back-btn" data-close="chartDataModal">
            <svg
              width="18"
              height="18"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <line x1="19" y1="12" x2="5" y2="12"></line>
              <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            Close
          </button>
        </div>
        <div class="modal-body-white">
          <h3 id="chartDataTitle" class="modal-title-green">
            Data Point Details
          </h3>
          <div id="chartDataContent" class="chart-data-content">
            <!-- Dynamic content will be loaded here -->
          </div>
        </div>
      </div>
    </div>

    <!-- Main Dashboard -->
    <div id="dashboard">
      <!-- Header with Back Button -->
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
          <!-- BACK BUTTON - Initially Hidden -->
          <button class="back-btn" id="backBtn" style="display: none">
            <svg
              width="18"
              height="18"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <line x1="19" y1="12" x2="5" y2="12"></line>
              <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span>Back</span>
          </button>
          
          <!-- LOGOUT BUTTON - Initially Visible -->
          <button class="logout-btn" id="logoutBtn">
            <svg
              width="18"
              height="18"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
              <polyline points="16 17 21 12 16 7"></polyline>
              <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            <span>Logout</span>
          </button>
        </div>
      </header>

      <!-- Home Page -->
      <div id="homePage" class="page active">
        <!-- Welcome Section -->
        <section class="welcome-section">
          <div class="welcome-content">
            <h1 class="welcome-title">Welcome, COACH!</h1>
            <p class="welcome-subtitle">
              Monitor your classes, athletes, and responsibilities
            </p>

            <!-- Stats Cards Inside Welcome Section -->
            <div class="stats-inline">
              <div class="sport-badge-glass sport-badge-info">
                <div class="sport-icon sport-icon-image">
                  <img
                    src="elements/sports.png"
                    alt="Sport Icon"
                    class="stat-icon-img"
                  />
                </div>
                <div class="sport-info">
                  <span class="sport-label">Assigned Sport</span>
                  <span class="sport-value" id="assignedSport">Basketball</span>
                </div>
              </div>

              <div
                class="sport-badge-glass stat-card-clickable"
                data-page="classes"
              >
                <div class="sport-icon sport-icon-image">
                  <img
                    src="elements/class.png"
                    alt="Classes Icon"
                    class="stat-icon-img"
                  />
                </div>
                <div class="sport-info">
                  <span class="sport-label">Classes You Teach</span>
                  <span class="sport-value" id="classCount">0</span>
                  <span class="sport-subtitle">Classes this semester</span>
                </div>
              </div>

              <div
                class="sport-badge-glass stat-card-clickable"
                data-page="athletes"
              >
                <div class="sport-icon sport-icon-image">
                  <img
                    src="elements/athletes.png"
                    alt="Athletes Icon"
                    class="stat-icon-img"
                  />
                </div>
                <div class="sport-info">
                  <span class="sport-label">Athletes Under Your Guidance</span>
                  <span class="sport-value" id="totalAthletes">0</span>
                  <span class="sport-subtitle">Student-athletes</span>
                </div>
              </div>

              <div
                class="sport-badge-glass stat-card-clickable"
                data-page="all-students"
              >
                <div class="sport-icon sport-icon-image">
                  <img
                    src="elements/totalstudents.png"
                    alt="Students Icon"
                    class="stat-icon-img"
                  />
                </div>
                <div class="sport-info">
                  <span class="sport-label">Total Students Enrolled</span>
                  <span class="sport-value" id="totalStudents">0</span>
                  <span class="sport-subtitle">Students in total</span>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- Classes Page -->
      <section id="classesPage" class="page">
        <div class="page-header-hero">
          <div class="page-header-content">
            <div class="page-header-text">
              <h2 class="page-title-hero">My Classes</h2>
              <p class="page-subtitle-hero">Overview of all assigned classes</p>
            </div>
            <div class="page-header-search">
              <div class="search-box-hero">
                <svg
                  width="24"
                  height="24"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2.5"
                >
                  <circle cx="11" cy="11" r="8"></circle>
                  <path d="m21 21-4.35-4.35"></path>
                </svg>
                <input
                  type="text"
                  id="classSearch"
                  placeholder="Search classes by name, college, course..."
                />
              </div>
            </div>
          </div>
        </div>
        <div class="page-content-scrollable">
          <div id="classesGrid" class="classes-grid">
            <!-- Classes will be dynamically loaded here -->
          </div>
        </div>
      </section>

      <!-- Athletes Page -->
      <section id="athletesPage" class="page">
        <div class="page-header-hero">
          <div class="page-header-content">
            <div class="page-header-text">
              <h2 class="page-title-hero">Athletes Under Your Guidance</h2>
              <p class="page-subtitle-hero">Manage and track your athletes</p>
            </div>
            <div class="page-header-actions">
              <div class="search-box-hero">
                <svg
                  width="24"
                  height="24"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2.5"
                >
                  <circle cx="11" cy="11" r="8"></circle>
                  <path d="m21 21-4.35-4.35"></path>
                </svg>
                <input
                  type="text"
                  id="athleteSearch"
                  placeholder="Search athletes by ID, name, gender..."
                />
              </div>
              <div class="action-buttons-hero">
                <button
                  class="btn btn-add-hero"
                  id="addAthleteBtn"
                  title="Add Athlete"
                >
                  <svg
                    width="22"
                    height="22"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                  >
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                  </svg>
                  Add
                </button>
              </div>
            </div>
          </div>
        </div>
        <div class="page-content-scrollable">
          <div class="table-container">
            <table id="athletesTable">
              <thead>
                <tr>
                  <th>USER ID</th>
                  <th>STUDENT NAME</th>
                  <th>USER TYPE</th>
                  <th>GENDER</th>
                  <th>ACTIONS</th>
                </tr>
              </thead>
              <tbody id="athletesTableBody">
                <!-- Data will be loaded dynamically -->
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- All Students Page -->
      <section id="all-studentsPage" class="page">
        <div class="page-header-hero">
          <div class="page-header-content">
            <div class="page-header-text">
              <h2 class="page-title-hero">All Students</h2>
              <p class="page-subtitle-hero">
                Complete list of students and athletes
              </p>
            </div>
            <div class="page-header-search">
              <div class="search-box-hero">
                <svg
                  width="24"
                  height="24"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2.5"
                >
                  <circle cx="11" cy="11" r="8"></circle>
                  <path d="m21 21-4.35-4.35"></path>
                </svg>
                <input
                  type="text"
                  id="studentSearch"
                  placeholder="Search students by ID, name, gender..."
                />
              </div>
            </div>
          </div>
        </div>
        <div class="page-content-scrollable">
          <div class="table-container">
            <table id="studentsTable">
              <thead>
                <tr>
                  <th>USER ID</th>
                  <th>STUDENT NAME</th>
                  <th>USER TYPE</th>
                  <th>GENDER</th>
                  <th>ACTIONS</th>
                </tr>
              </thead>
              <tbody id="studentsTableBody">
                <!-- Data will be loaded dynamically -->
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- Class Details Page -->
      <section id="classDetailsPage" class="page">
        <div class="page-header-hero">
          <div class="page-header-content">
            <div class="page-header-text">
              <h2 class="page-title-hero" id="classDetailsTitle">
                Class Students
              </h2>
              <p class="page-subtitle-hero" id="classDetailsSubtitle">
                Students in this class
              </p>
            </div>
            <div class="page-header-actions">
              <div class="search-box-hero">
                <svg
                  width="24"
                  height="24"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2.5"
                >
                  <circle cx="11" cy="11" r="8"></circle>
                  <path d="m21 21-4.35-4.35"></path>
                </svg>
                <input
                  type="text"
                  id="classStudentSearch"
                  placeholder="Search students in this class..."
                />
              </div>
              <div class="action-buttons-hero">
                <button
                  class="btn btn-add-hero"
                  id="addClassStudentBtn"
                  title="Add Student"
                >
                  <svg
                    width="22"
                    height="22"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                  >
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                  </svg>
                  Add Student
                </button>
              </div>
            </div>
          </div>
        </div>
        <div class="page-content-scrollable">
          <div class="table-container">
            <table id="classStudentsTable">
              <thead>
                <tr>
                  <th>USER ID</th>
                  <th>STUDENT NAME</th>
                  <th>USER TYPE</th>
                  <th>GENDER</th>
                  <th>ACTIONS</th>
                </tr>
              </thead>
              <tbody id="classStudentsTableBody">
                <!-- Data will be loaded dynamically -->
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- Student Profile Page WITH CHARTS -->
      <section id="studentProfilePage" class="page">
        <div class="profile-page-header">
          <div class="profile-header-content">
            <div class="profile-header-left">
              <div class="profile-avatar">
                <svg
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                >
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
              </div>
              <div class="profile-header-info">
                <h2 class="profile-name" id="profileName">Student Name</h2>
                <p class="profile-id" id="profileId">ID: STU001</p>
                <div class="profile-badges">
                  <span class="profile-badge" id="profileTypeBadge"
                    >Student</span
                  >
                  <span
                    class="profile-badge profile-badge-gender"
                    id="profileGenderBadge"
                    >Male</span
                  >
                </div>
              </div>
            </div>
            <button class="btn-profile-edit" id="profileEditBtn">
              <svg
                width="18"
                height="18"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <path
                  d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"
                ></path>
                <path
                  d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"
                ></path>
              </svg>
              Edit Profile
            </button>
          </div>
        </div>

        <div class="profile-page-content">
          <div class="profile-grid-layout">
            <!-- Basic Information -->
            <div class="profile-card">
              <div class="profile-card-header">
                <svg
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                >
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <h3>Basic Information</h3>
              </div>
              <div class="profile-card-body" id="basicInfoContent">
                <!-- Loaded dynamically -->
              </div>
            </div>

            <!-- Academic Information -->
            <div class="profile-card">
              <div class="profile-card-header">
                <svg
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                >
                  <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                  <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                </svg>
                <h3>Academic Information</h3>
              </div>
              <div class="profile-card-body" id="academicInfoContent">
                <!-- Loaded dynamically -->
              </div>
            </div>

            <!-- BMI Statistics WITH CHART -->
            <div class="profile-card">
              <div class="profile-card-header">
                <svg
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                >
                  <path
                    d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"
                  ></path>
                </svg>
                <h3>BMI Statistics</h3>
              </div>
              <div class="profile-card-body">
                <canvas id="bmiChart" style="max-height: 300px"></canvas>
              </div>
            </div>

            <!-- Jump Height Statistics WITH CHART -->
            <div class="profile-card">
              <div class="profile-card-header">
                <svg
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                >
                  <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
                </svg>
                <h3>Jump Height Statistics</h3>
              </div>
              <div class="profile-card-body">
                <canvas id="jumpChart" style="max-height: 300px"></canvas>
              </div>
            </div>

            <!-- Recommendations -->
            <div class="profile-card profile-card-full">
              <div class="profile-card-header">
                <svg
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                >
                  <path
                    d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"
                  ></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="16" y1="13" x2="8" y2="13"></line>
                  <line x1="16" y1="17" x2="8" y2="17"></line>
                  <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                <h3>Training Recommendations</h3>
              </div>
              <div class="profile-card-body" id="recommendationsContent">
                <!-- Loaded dynamically -->
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <!-- Add/Edit Class Modal -->
    <div id="classModal" class="modal">
      <div class="modal-content">
        <div class="modal-header-green">
          <div class="modal-header-content">
            <img
              src="elements/LOGO.png"
              alt="vumpIT Logo"
              class="logo"
              style="width: 150px; height: 80px; object-fit: contain"
            />
          </div>
          <button class="modal-back-btn" data-close="classModal">
            <svg
              width="18"
              height="18"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <line x1="19" y1="12" x2="5" y2="12"></line>
              <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            Close
          </button>
        </div>
        <div class="modal-body-white">
          <h3 id="classModalTitle" class="modal-title-green">Add New Class</h3>
          <form id="classForm">
            <input type="hidden" id="editClassId" />
            <div class="form-group">
              <label for="className">Class Name *</label>
              <input
                type="text"
                id="className"
                required
                placeholder="Enter Class Name"
              />
            </div>
            <div class="form-group">
              <label for="classCollege">College *</label>
              <select id="classCollege" required>
                <option value="">Select College</option>
                <option value="College of Agriculture">
                  College of Agriculture
                </option>
                <option value="College of Allied Medicine">
                  College of Allied Medicine
                </option>
                <option value="College of Arts & Sciences">
                  College of Arts & Sciences
                </option>
                <option
                  value="College of Administration, Business, Hospitality Management & Accountancy"
                >
                  College of Administration, Business, Hospitality Management &
                  Accountancy
                </option>
                <option value="College of Engineering">
                  College of Engineering
                </option>
                <option value="College of Teacher Education">
                  College of Teacher Education
                </option>
                <option value="College of Industrial Technology">
                  College of Industrial Technology
                </option>
                <option value="Institute of Human Kinetics">
                  Institute of Human Kinetics
                </option>
              </select>
            </div>
            <div class="form-group">
              <label for="classCourse">Course *</label>
              <input
                type="text"
                id="classCourse"
                required
                placeholder="Enter Course"
              />
            </div>
            <div class="form-group">
              <label for="classYear">Year Level *</label>
              <select id="classYear" required>
                <option value="">Select Year</option>
                <option value="I">I</option>
                <option value="II">II</option>
                <option value="III">III</option>
                <option value="IV">IV</option>
              </select>
            </div>
            <div class="form-group">
              <label for="classSection">Section *</label>
              <input
                type="text"
                id="classSection"
                required
                placeholder="Enter Section"
              />
            </div>
            <div class="modal-footer-buttons">
              <button type="submit" class="btn btn-save">Save Changes</button>
              <button
                type="button"
                class="btn btn-reset"
                onclick="document.getElementById('classForm').reset()"
              >
                Reset
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Add/Edit Student/Athlete Modal - UPDATED: SPORT FIELD REMOVED -->
    <!-- ✅ SIMPLIFIED STUDENT MODAL - Replace existing studentModal in coach.php -->
<!-- Removed: BMI Stats, Jump Stats, Training Recommendations -->
<!-- Added: Auto-population support for class context -->

<div id="studentModal" class="modal">
  <div class="modal-content modal-large-form">
    <div class="modal-header-green">
      <div class="modal-header-content">
        <img
          src="elements/LOGO.png"
          alt="vumpIT Logo"
          class="logo"
          style="width: 150px; height: 80px; object-fit: contain"
        />
      </div>
      <button class="modal-back-btn" data-close="studentModal">
        <svg
          width="18"
          height="18"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
        >
          <line x1="19" y1="12" x2="5" y2="12"></line>
          <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
        Close
      </button>
    </div>
    <div class="modal-body-white modal-body-scrollable">
      <h3 id="studentModalTitle" class="modal-title-green">
        Add New Student
      </h3>
      <form id="studentForm">
        <input type="hidden" id="editStudentId" />

        <!-- ✅ SECTION 1: Basic Information (Required Fields Only) -->
        <div class="form-section">
          <h4 class="form-section-title">Basic Information</h4>
          <div class="form-row">
            <div class="form-group">
              <label for="studentUserId">User ID *</label>
              <input
                type="text"
                id="studentUserId"
                required
                placeholder="Enter User ID (e.g., STU001)"
              />
            </div>
            <div class="form-group">
              <label for="studentName">Full Name *</label>
              <input
                type="text"
                id="studentName"
                required
                placeholder="Enter Full Name"
              />
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="studentGender">Gender *</label>
              <select id="studentGender" required>
                <option value="">Select Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
              </select>
            </div>
            <div class="form-group">
              <label for="studentUserType">User Type *</label>
              <select id="studentUserType" required>
                <option value="student" selected>Student</option>
                <option value="athlete">Athlete</option>
              </select>
            </div>
          </div>
        </div>

        <!-- ✅ SECTION 2: Academic Information (Auto-populated from class or manual) -->
        <div class="form-section">
          <h4 class="form-section-title">
            Academic Information
            <!-- Badge will be added dynamically if auto-populated -->
          </h4>
          <div class="form-row">
            <div class="form-group">
              <label for="studentCollege">College</label>
              <select id="studentCollege">
                <option value="">Select College</option>
                <option value="College of Agriculture">
                  College of Agriculture
                </option>
                <option value="College of Allied Medicine">
                  College of Allied Medicine
                </option>
                <option value="College of Arts & Sciences">
                  College of Arts & Sciences
                </option>
                <option
                  value="College of Administration, Business, Hospitality Management & Accountancy"
                >
                  College of Administration, Business, Hospitality
                  Management & Accountancy
                </option>
                <option value="College of Engineering">
                  College of Engineering
                </option>
                <option value="College of Teacher Education">
                  College of Teacher Education
                </option>
                <option value="College of Industrial Technology">
                  College of Industrial Technology
                </option>
                <option value="Institute of Human Kinetics">
                  Institute of Human Kinetics
                </option>
              </select>
            </div>
            <div class="form-group">
              <label for="studentCourse">Course</label>
              <input
                type="text"
                id="studentCourse"
                placeholder="Enter Course"
              />
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="studentYear">Year Level</label>
              <select id="studentYear">
                <option value="">Select Year</option>
                <option value="I">I</option>
                <option value="II">II</option>
                <option value="III">III</option>
                <option value="IV">IV</option>
              </select>
            </div>
            <div class="form-group">
              <label for="studentSection">Section</label>
              <input
                type="text"
                id="studentSection"
                placeholder="Enter Section"
              />
            </div>
          </div>
        </div>

        <!-- ✅ FOOTER: Submit/Reset Buttons -->
        <div class="modal-footer-buttons">
          <button type="submit" class="btn btn-save">Save Changes</button>
          <button
            type="button"
            class="btn btn-reset"
            onclick="document.getElementById('studentForm').reset(); clearUserIdError('studentUserId');"
          >
            Reset
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<style>
/* ✅ Styling for auto-populated badge */
.auto-populated-badge {
  display: inline-block;
  background: #10b981;
  color: white;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
  margin-left: 10px;
  animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
  from { opacity: 0; transform: scale(0.9); }
  to { opacity: 1; transform: scale(1); }
}

/* ✅ Disabled field styling */
select:disabled,
input:disabled {
  background-color: #f3f4f6 !important;
  cursor: not-allowed;
  opacity: 0.7;
}
</style>

    <script src="js/data.js"></script>
    <script src="js/coach.js"></script>
  </body>
</html>