    /* ── DOM REFS ── */
    const loader       = document.getElementById('loader');
    const siteHeader   = document.querySelector('.site-header');
    const progressBar  = document.getElementById('progressBar');
    const cursorGlow   = document.getElementById('cursorGlow');
    const themeToggle  = document.getElementById('themeToggle');
    const menuBtn      = document.getElementById('menuBtn');
    const navMenu      = document.getElementById('navMenu');
    const navLinks     = [...document.querySelectorAll('nav ul li a')];
    const revealEls    = document.querySelectorAll('.reveal');
    const typingEl     = document.getElementById('typing');
    const projModal    = document.getElementById('projectModal');
    const modalClose   = document.getElementById('modalClose');
    const modalBack    = document.getElementById('modalBack');
    const certModal    = document.getElementById('certModal');
    const certModalClose = document.getElementById('certModalClose');
    const certModalBack  = document.getElementById('certModalBack');
    const contactForm  = document.getElementById('contactForm');
    const formStatus   = document.getElementById('formStatus');
    const formBtn      = document.getElementById('formSubmitBtn');
    const copyEmailBtn = document.getElementById('copyEmailBtn');
    const root         = document.documentElement;

    /* ── LOADER (NON-BLOCKING) ── */
    const hideLoader = () => {
      if (!loader || loader.classList.contains('hidden')) return;
      loader.classList.add('hidden');
      loader.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('loading');
    };
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => setTimeout(hideLoader, 100), { once: true });
    } else {
      setTimeout(hideLoader, 100);
    }
    window.addEventListener('load', hideLoader, { once: true });

    /* ── CURSOR GLOW (FINE POINTER + RAF THROTTLED) ── */
    if (cursorGlow && window.matchMedia && window.matchMedia('(pointer: fine)').matches) {
      let pointerRaf = 0;
      let nextX = 0;
      let nextY = 0;
      document.addEventListener('pointermove', e => {
        nextX = e.clientX;
        nextY = e.clientY;
        if (!pointerRaf) {
          pointerRaf = requestAnimationFrame(() => {
            cursorGlow.style.setProperty('--cx', nextX + 'px');
            cursorGlow.style.setProperty('--cy', nextY + 'px');
            pointerRaf = 0;
          });
        }
      }, { passive: true });
    } else if (cursorGlow) {
      cursorGlow.style.display = 'none';
    }

    /* ── SCROLL PROGRESS + HEADER ELEVATION (RAF THROTTLED) ── */
    if (progressBar || siteHeader) {
      let scrollRaf = 0;
      const updateScrollUI = () => {
        if (progressBar) {
          const s = document.documentElement.scrollHeight - window.innerHeight;
          progressBar.style.width = s > 0 ? (window.scrollY / s * 100) + '%' : '0%';
        }
        if (siteHeader) {
          siteHeader.classList.toggle('scrolled', window.scrollY > 24);
        }
        scrollRaf = 0;
      };
      updateScrollUI();
      window.addEventListener('scroll', () => {
        if (!scrollRaf) {
          scrollRaf = requestAnimationFrame(updateScrollUI);
        }
      }, { passive: true });
    }

    /* ── THEME ── */
    if (themeToggle) {
      const updateThemeLabel = () => {
        const l = root.classList.contains('light-theme');
        themeToggle.setAttribute('aria-label', l ? 'Switch to dark theme' : 'Switch to light theme');
        themeToggle.setAttribute('aria-pressed', String(l));
      };
      updateThemeLabel();
      themeToggle.addEventListener('click', () => {
        const l = root.classList.toggle('light-theme');
        try { localStorage.setItem('portfolioTheme', l ? 'light' : 'dark'); } catch (e) {}
        updateThemeLabel();
      });
    }

    /* ── MOBILE MENU ── */
    const setMenuOpen = (open) => {
      if (!menuBtn || !navMenu) return;
      navMenu.classList.toggle('active', open);
      document.body.classList.toggle('menu-open', open);
      menuBtn.setAttribute('aria-expanded', String(open));
      menuBtn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
      menuBtn.innerHTML = open
        ? '<i class="fas fa-xmark" aria-hidden="true"></i>'
        : '<i class="fas fa-bars" aria-hidden="true"></i>';
    };

    if (menuBtn && navMenu) {
      menuBtn.addEventListener('click', () => {
        const isOpen = navMenu.classList.contains('active');
        setMenuOpen(!isOpen);
        if (!isOpen && navLinks.length) {
          navLinks[0].focus();
        }
      });

      navLinks.forEach(l => l.addEventListener('click', () => setMenuOpen(false)));

      document.addEventListener('click', e => {
        if (navMenu.classList.contains('active') &&
            !navMenu.contains(e.target) &&
            !menuBtn.contains(e.target)) {
          setMenuOpen(false);
        }
      });
    }

    /* ── REVEAL ON SCROLL ── */
    if (revealEls.length && 'IntersectionObserver' in window) {
      const revealObs = new IntersectionObserver(entries => {
        entries.forEach(e => {
          if (e.isIntersecting) {
            e.target.classList.add('visible');
            revealObs.unobserve(e.target);
          }
        });
      }, { threshold: 0.1 });
      revealEls.forEach(el => revealObs.observe(el));
    } else {
      revealEls.forEach(el => el.classList.add('visible'));
    }

    /* ── ACTIVE NAV ── */
    if (navLinks.length && 'IntersectionObserver' in window) {
      const sectionObs = new IntersectionObserver(entries => {
        entries.forEach(e => {
          if (e.isIntersecting) {
            const href = '#' + e.target.id;
            if (navLinks.some(l => l.getAttribute('href') === href)) {
              navLinks.forEach(l => l.classList.toggle('active', l.getAttribute('href') === href));
            }
          }
        });
      }, { rootMargin: '-32% 0px -55% 0px' });
      document.querySelectorAll('main section[id]').forEach(s => sectionObs.observe(s));
    }

    /* ── TYPING EFFECT ── */
    if (typingEl) {
      const roles = [
        'Frontend Developer', 'React Developer', 'Java Programmer',
        'Python Enthusiast', 'Data Analytics Learner',
        'Tableau Dashboard Builder', 'Full-Stack Learner', 'UI/UX Explorer'
      ];
      let ri = 0, ci = 0, deleting = false;
      function typeRole() {
        const r = roles[ri];
        typingEl.textContent = r.slice(0, ci);
        if (!deleting && ci < r.length) { ci++; }
        else if (deleting && ci > 0) { ci--; }
        if (ci === r.length) { deleting = true; setTimeout(typeRole, 1200); return; }
        if (deleting && ci === 0) { deleting = false; ri = (ri + 1) % roles.length; }
        setTimeout(typeRole, deleting ? 42 : 78);
      }
      typeRole();
    }

    /* ── PROJECT FILTERS ── */
    const filterBtns = [...document.querySelectorAll('.filter-btn')];
    const projCards  = [...document.querySelectorAll('.proj-card[data-categories]')];
    const filterMeta = document.getElementById('projectsFilterMeta');
    if (filterBtns.length && projCards.length) {
      const totalCards = projCards.length;
      filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
          const filter = btn.dataset.filter;
          let visibleCount = 0;
          filterBtns.forEach(b => {
            const isActive = b === btn;
            b.classList.toggle('active', isActive);
            b.setAttribute('aria-pressed', String(isActive));
          });
          projCards.forEach(card => {
            const cats = (card.dataset.categories || '').trim().split(/\s+/);
            const match = filter === 'all' || cats.includes(filter);
            card.classList.toggle('is-hidden', !match);
            if (match) visibleCount++;
          });
          if (filterMeta) {
            const label = btn.textContent.replace(/\s*\(\d+\)\s*$/, '').trim();
            filterMeta.textContent = filter === 'all'
              ? `Showing ${visibleCount} of ${totalCards} projects`
              : `Showing ${visibleCount} of ${totalCards} projects · ${label}`;
          }
        });
      });
    }

    /* ── PROJECT MODAL DATA & ACCESSIBILITY ── */
    const projects = {
      wodhara: {
        icon: 'fas fa-book-journal-whills',
        category: 'Full Stack Development · Academic Publishing',
        title: 'Wodhara Publications',
        overview: 'An academic journal publishing and research discovery platform combining a typed React + Vite client application with a Python FastAPI backend and PostgreSQL persistence.',
        problem: 'Academic publications and research catalogs require structured data modeling, schema evolution control, and clean API boundaries between frontend interfaces and relational databases.',
        objectives: 'Design a maintainable full-stack architecture connecting a modern TypeScript React frontend with FastAPI services and versioned PostgreSQL schemas.',
        architecture: 'React.js + TypeScript + Vite frontend client communicating with a Python FastAPI REST service backed by PostgreSQL, SQLAlchemy ORM models, and Alembic database migrations.',
        tags: ['React.js', 'TypeScript', 'Vite', 'Python', 'FastAPI', 'PostgreSQL', 'SQLAlchemy', 'Alembic'],
        points: [
          'Modular React.js + TypeScript client bundled with Vite.',
          'Python FastAPI service layer for structured backend APIs.',
          'Relational schema modeling using SQLAlchemy ORM and PostgreSQL.',
          'Database schema versioning workflow managed with Alembic migrations.',
          'Module-level workflows (e.g., author/reviewer features) are kept strictly as verified architecture scope pending public source access.'
        ],
        contribution: 'Full-stack development across typed React components, FastAPI backend endpoints, SQLAlchemy models, and Alembic/PostgreSQL integration.',
        challenges: 'Detailed implementation logs and troubleshooting metrics are omitted because the repository is private and not publicly indexed.',
        screenshots: [],
        github: null,
        demo: null,
        statusNote: 'Screenshot placeholder · Repository private or pending · Live demo not deployed'
      },
      jhpiego: {
        icon: 'fas fa-headset',
        category: 'Full Stack / Software Development · Telecommunication',
        title: 'Jhpiego Telecommunication Project',
        overview: 'A telecommunication software application supporting agent terminal operations, structured call log management, disposition tracking, and multi-criteria filtering.',
        problem: 'Telecommunication agent teams need reliable browser terminals and structured SQL-backed workflows to record call outcomes, search logs, and track dispositions consistently.',
        objectives: 'Support responsive agent terminal workflows integrated with backend APIs and relational SQL storage for accurate call tracking and filtering.',
        architecture: 'JavaScript client interface integrated with Python FastAPI backend endpoints and SQL database operations for call records, disposition updates, and query filtering.',
        tags: ['Python', 'FastAPI', 'SQL', 'JavaScript', 'API Integration', 'Database Management'],
        points: [
          'Agent terminal UI workflows connected to backend APIs.',
          'Structured call log recording and retrieval backed by SQL tables.',
          'Call disposition tracking and status handling.',
          'Filter workflows across call records and agent activity.'
        ],
        contribution: 'Worked across Python FastAPI API integration, SQL database querying and management, and JavaScript frontend/terminal coordination.',
        challenges: 'Coordinating consistent state updates between client terminal views, backend APIs, and relational call records; internal deployment details remain private.',
        screenshots: [],
        github: null,
        demo: null,
        statusNote: 'Private organizational project · Screenshots & source unavailable · Live demo not deployed'
      },
      verdora: {
        icon: 'fas fa-leaf',
        category: 'Full Stack Web Development',
        title: 'Verdora Zen',
        overview: 'A modern full-stack web application featuring structured menu, category, promotional offer, about, and customer contact pages backed by Django and PostgreSQL.',
        problem: 'Service and catalog-focused web experiences require cohesive multi-page navigation paired with a reliable relational backend for structured content and inquiries.',
        objectives: 'Build a clean React web interface seamlessly backed by Django server logic and a PostgreSQL relational database.',
        architecture: 'React frontend views paired with a Django backend framework and PostgreSQL relational data store.',
        tags: ['React', 'Django', 'PostgreSQL', 'HTML5', 'CSS3', 'JavaScript'],
        points: [
          'Interactive menu and category browsing layout.',
          'Dedicated offers showcase alongside About and Contact sections.',
          'Component-driven React UI integrated with Django.',
          'PostgreSQL relational database persistence.'
        ],
        contribution: 'Full-stack web implementation across React frontend pages, Django backend integration, and PostgreSQL schema setup.',
        challenges: 'Public repository link and verified UI captures are pending, so specific implementation hurdles are not claimed without codebase artifacts.',
        screenshots: [],
        github: null,
        demo: null,
        statusNote: 'Screenshot placeholder · Public repo link pending · Live demo not deployed'
      },
      career: {
        icon: 'fas fa-route',
        category: 'Machine Learning · Full Stack Backend',
        title: 'Career Path Recommendation System',
        overview: 'A Flask + MySQL machine learning web platform that recommends suitable career paths from academic scores, skills, and interests, complete with PDF resume skill extraction and learning roadmaps.',
        problem: 'Students often lack structured, data-driven tools that translate subject grades, technical skills, and resume content into concrete career options and skill-gap plans.',
        objectives: 'Combine a supervised Scikit-learn classification pipeline with a Flask web application, MySQL history tracking, PDF resume parsing, and actionable roadmap views.',
        architecture: 'Python Flask server + MySQL (career_db) database connecting web views, Werkzeug auth, RandomForestClassifier serialized via Joblib (model.pkl), and PyPDF2 resume parser (utils/predictor.py).',
        tags: ['Python', 'Scikit-learn', 'Flask', 'MySQL', 'Pandas', 'NumPy', 'PyPDF2', 'Joblib'],
        points: [
          'Trained a Scikit-learn RandomForestClassifier serialized with Joblib for real-time inference.',
          'Outputs top-3 career recommendations with confidence percentages and readiness scores.',
          'Parses uploaded PDF resumes via PyPDF2 to validate resumes and match technical skills.',
          'Generates missing-skill gap breakdowns and curated learning roadmaps per role.',
          'Includes Flask user/admin authentication, JSON API endpoints, and MySQL prediction history.'
        ],
        contribution: 'Designed and implemented the ML model training pipeline, Flask backend routes/auth, MySQL schema (database.sql), PDF resume extractor, and frontend dashboard integration.',
        challenges: 'Handling non-resume PDF uploads and aligning numeric/categorical feature encoding between training (model.py) and live Flask inference; solved using a minimum technical-keyword validation threshold and shared preprocessing artifacts.',
        screenshots: [],
        github: 'https://github.com/divyanshm-10/Career-Path-Recommendation-System-using-ML-Algorithms',
        demo: null,
        statusNote: 'GitHub repository verified · Screenshots pending · Live Flask demo not deployed'
      },
      library: {
        icon: 'fas fa-book-open-reader',
        category: 'Full Stack Development · PHP & MySQL',
        title: 'Digital Library System',
        overview: 'An end-to-end PHP and MySQL web application built to digitize book cataloguing, student/member accounts, book reservations, billing, and issue/return operations.',
        problem: 'Manual library registers make tracking issued books, overdue dates, member accounts, and inventory updates slow and error-prone.',
        objectives: 'Automate catalog browsing, borrowing transactions, booking/billing workflows, and admin inventory management using relational SQL tables.',
        architecture: 'HTML5, CSS3, and JavaScript frontend templates served by Core PHP session/CRUD handlers connected to a normalized MySQL relational database.',
        tags: ['PHP', 'MySQL', 'HTML5', 'CSS3', 'JavaScript', 'Relational SQL'],
        points: [
          'Designed a normalised relational database schema for books, users, and transaction records.',
          'Built CRUD operations for book cataloguing, user management, and admin controls in PHP.',
          'Implemented issue, booking, billing, and return workflows with date validation.',
          'Applied form validation, session management, and SQL query safety basics.'
        ],
        contribution: 'Independently designed the relational MySQL schema, PHP server-side CRUD logic, admin controls, and responsive web interface.',
        challenges: 'Keeping book stock counts synchronized across concurrent issue, reservation, and return actions; addressed through relational status checks and date validation in PHP.',
        screenshots: [],
        github: null,
        demo: null,
        statusNote: 'Screenshot placeholder · Standalone GitHub repo link pending · Live demo not deployed'
      },
      titanic: {
        icon: 'fas fa-chart-line',
        category: 'Data Analytics · Python EDA & Tableau',
        title: 'Titanic Dataset Analysis',
        overview: 'Exploratory data analysis in Python paired with an interactive Tableau Survival Dashboard examining 891 passenger records (342 survivors, 38.38% overall survival rate).',
        problem: 'Raw passenger manifests contain missing values (such as Age and Cabin) and overlapping demographic variables that obscure which factors drove survival outcomes.',
        objectives: 'Clean missing fields systematically, uncover survival correlations using Python visual EDA, and present clear executive KPIs in Tableau.',
        architecture: 'Python data cleaning and exploratory plots (Pandas, Matplotlib, Seaborn) paired with a multi-chart Tableau Survival Dashboard.',
        tags: ['Python', 'Pandas', 'Matplotlib', 'Seaborn', 'Tableau', 'EDA'],
        points: [
          'Handled missing Age and Cabin records through targeted imputation and cabin-presence grouping.',
          'Evaluated survival segments by gender (74.2% Female vs 18.89% Male), passenger class, and cabin status.',
          'Plotted embarkation port survival distributions across Southampton, Cherbourg, and Queenstown.',
          'Summarized fare, age group, and family-size patterns via Seaborn/Matplotlib and Tableau cards.'
        ],
        contribution: 'Executed data cleaning, exploratory analysis, statistical grouping, and the full interactive Tableau Survival Dashboard layout.',
        challenges: 'Sparsely populated Cabin entries made raw cabin numbers noisy; solved by engineering a Cabin Known vs Cabin Unknown feature for survival comparison.',
        screenshots: [
          {
            src: 'proj-titanic-dashboard.webp',
            alt: 'Titanic Survival Dashboard screenshot in Tableau showing 891 passengers, 342 survivors, survival by gender, passenger class, and embarkation map',
            caption: 'Titanic Survival Dashboard (Tableau)'
          }
        ],
        github: 'https://github.com/divyanshm-10/Tableau-Dashboard-Design-repository-',
        demo: null,
        statusNote: 'GitHub & screenshot verified · Interactive Tableau workbook in repository'
      },
      diabetes: {
        icon: 'fas fa-heart-pulse',
        category: 'Data Analytics · Tableau Dashboard',
        title: 'Diabetes Tableau Dashboard',
        overview: 'A 3-view Tableau analytics suite profiling 768 patient records (34.9% overall diabetes rate, 121.7 avg glucose, 32.43 avg BMI) to highlight clinical risk thresholds and age-cohort trends.',
        problem: 'Healthcare datasets span multiple correlated indicators — glucose, BMI, insulin, blood pressure, pregnancies, and age — that are difficult to inspect in raw tabular tables.',
        objectives: 'Create an intuitive multi-page Tableau story covering population KPIs, high-risk metabolic thresholds, and age-stratified comparisons.',
        architecture: 'Structured clinical dataset transformed into 3 coordinated Tableau views: Overview KPIs, Risk Factor Breakdown, and Age Group Trends.',
        tags: ['Tableau', 'Data Analytics', 'KPI Design', 'Health Data EDA'],
        points: [
          'Overview dashboard: 768 total patients, 268 diabetic cases (34.9%), 121.7 avg glucose, and 32.43 avg BMI.',
          'Risk-factor view: compares diabetic vs non-diabetic rates across Glucose ranges, BMI categories, Blood Pressure, and Insulin levels.',
          'Demographic trend view: isolates risk progression across <30, 30–50, and >50 age bands and pregnancy counts.',
          'Consistent color encoding across diabetic vs non-diabetic cohorts.'
        ],
        contribution: 'Designed KPI cards, risk-bucket groupings (Glucose tiers, BMI ranges, Age groups), visual hierarchy, and all three Tableau dashboards.',
        challenges: 'Continuous clinical metrics like Glucose and Insulin needed readable thresholds; solved by grouping values into clinical brackets across dedicated dashboard pages.',
        screenshots: [
          {
            src: 'proj-diabetes-1.webp',
            alt: 'Diabetes Analysis Overview Tableau dashboard showing 768 patients, 34.9% diabetes rate, and glucose/BMI charts',
            caption: 'View 1 — Overview KPIs'
          },
          {
            src: 'proj-diabetes-2.webp',
            alt: 'Diabetes Risk Factors dashboard analyzing Glucose, BMI, Blood Pressure, and Insulin brackets',
            caption: 'View 2 — Risk Factor Breakdown'
          },
          {
            src: 'proj-diabetes-3.webp',
            alt: 'Diabetes Age Group Trends dashboard comparing outcomes across under 30, 30 to 50, and over 50 cohorts',
            caption: 'View 3 — Age Group Trends'
          }
        ],
        github: 'https://github.com/divyanshm-10/Tableau-Dashboard-Design-repository-',
        demo: null,
        statusNote: 'GitHub & 3 dashboard views verified · Live interactive embed not hosted'
      },
      ev: {
        icon: 'fas fa-bolt',
        category: 'Data Analytics · Tableau Geospatial & Market BI',
        title: 'EV Dataset Analysis',
        overview: 'Interactive Electric Vehicles Tableau dashboard profiling 150,446 registered vehicles — comparing BEV vs PHEV adoption, average electric range (109.2 km), top 10 makers, and state-level counts.',
        problem: 'Tracking electric vehicle adoption requires comparing battery capacity types, policy eligibility, geographic clustering, and manufacturer share simultaneously.',
        objectives: 'Visualize multi-year EV growth, Battery Electric (BEV) vs Plug-in Hybrid (PHEV) ratios, geospatial distribution, and CAFV policy eligibility in a single executive view.',
        architecture: 'Tableau workbook combining KPI summary banners, time-series registration trends, a US choropleth map, horizontal maker rankings, and CAFV eligibility donut/pie breakdowns.',
        tags: ['Tableau', 'Data Analytics', 'Geospatial Map', 'KPI Dashboard'],
        points: [
          'Population split: 116,771 BEVs (77.62%) vs 33,675 PHEVs (22.38%) across 150,446 total vehicles.',
          'Model-year registration trend line capturing accelerating EV adoption after 2018.',
          'US geospatial state map highlighting regional registration concentration.',
          'Top 10 manufacturer ranking led by Tesla (48.52% share) alongside CAFV eligibility slices.'
        ],
        contribution: 'Built the Tableau data model aggregations, percentage calculations, geospatial state map, and full dashboard composition.',
        challenges: 'Combining dense model-year series, long-tail manufacturers, and state map views cleanly; resolved by scoping manufacturer bars to Top 10 makers and pairing with concise KPI headers.',
        screenshots: [
          {
            src: 'proj-ev-dashboard.webp',
            alt: 'Electric Vehicles Tableau dashboard displaying 150,446 EVs, BEV vs PHEV split, US state map, and top 10 makers',
            caption: 'Electric Vehicles Dashboard (Tableau)'
          }
        ],
        github: 'https://github.com/divyanshm-10/Tableau-Dashboard-Design-repository-',
        demo: null,
        statusNote: 'GitHub & screenshot verified · Tableau workbook in repository'
      },
      students: {
        icon: 'fas fa-graduation-cap',
        category: 'Data Analytics · Python EDA & Tableau',
        title: 'Student Performance Analysis',
        overview: 'Academic performance analysis combining Python EDA (Pandas/Seaborn notebook) and a Tableau dashboard evaluating Math (66.09 avg), Reading (69.17 avg), and Writing (68.05 avg) scores.',
        problem: 'Educators and learners need clear visibility into how test preparation courses, parental education levels, and socioeconomic factors influence exam scores.',
        objectives: 'Analyze cross-subject score distributions in Python and deliver an interactive Tableau performance tracker by demographic and preparation segments.',
        architecture: 'Python EDA script & HTML report (StudentsPerformance.html) paired with a Tableau workbook (Students Performencs.twb) and dashboard visual.',
        tags: ['Python', 'Pandas', 'Seaborn', 'Tableau', 'EDA'],
        points: [
          'Subject KPI benchmarks: Average Math 66.089, Reading 69.169, and Writing 68.054.',
          'Evaluates the 35.80% student test preparation completion group against non-prep scores.',
          'Compares score tiers across parental education backgrounds and gender cohorts.',
          'Correlates performance across Math, Reading, and Writing in both Python notebook plots and Tableau.'
        ],
        contribution: 'Conducted Python data exploration (StudentsPerformance.html), computed demographic segment averages, and designed the Tableau dashboard.',
        challenges: 'Presenting three correlated exam metrics alongside categorical education factors without visual clutter; structured using stacked performance tiers and aligned KPI headers.',
        screenshots: [
          {
            src: 'proj-students-dashboard.webp',
            alt: 'Students Performance Tableau dashboard showing Math, Reading, Writing average scores, test preparation rate, and parental education charts',
            caption: 'Students Performance Dashboard (Tableau)'
          }
        ],
        github: 'https://github.com/divyanshm-10/-Student-Performance-Analysis',
        demo: null,
        statusNote: 'GitHub & screenshot verified · Live web demo not deployed'
      }
    };

    let lastFocusedEl = null;
    const modalIconEl   = document.getElementById('modalIcon');
    const modalMetaEl   = document.getElementById('modalMeta');
    const modalTitleEl  = document.getElementById('modalTitle');
    const modalMediaEl  = document.getElementById('modalMedia');
    const modalOverviewEl = document.getElementById('modalOverview');
    const modalProblemEl  = document.getElementById('modalProblem');
    const modalObjectivesEl = document.getElementById('modalObjectives');
    const modalArchEl   = document.getElementById('modalArchitecture');
    const modalListEl   = document.getElementById('modalList');
    const modalTagsEl   = document.getElementById('modalTags');
    const modalContribEl = document.getElementById('modalContribution');
    const modalChallengesEl = document.getElementById('modalChallenges');
    const modalGithubEl = document.getElementById('modalGithub');
    const modalDemoEl   = document.getElementById('modalDemo');
    const modalStatusEl = document.getElementById('modalStatusNote');

    const getFocusables = (container) => {
      if (!container) return [];
      return [...container.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])')]
        .filter(el => !el.hidden && el.getClientRects().length > 0);
    };

    function openModal(key) {
      const p = projects[key];
      if (!p || !projModal) return;
      lastFocusedEl = document.activeElement;
      const modalBox = projModal.querySelector('.modal-box');
      if (modalBox) modalBox.scrollTop = 0;

      if (modalIconEl) {
        const icon = document.createElement('i');
        icon.className = p.icon;
        icon.setAttribute('aria-hidden', 'true');
        modalIconEl.replaceChildren(icon);
      }
      if (modalMetaEl) modalMetaEl.textContent = p.category || '';
      if (modalTitleEl) modalTitleEl.textContent = p.title;
      if (modalOverviewEl) modalOverviewEl.textContent = p.overview;
      if (modalProblemEl) modalProblemEl.textContent = p.problem;
      if (modalObjectivesEl) modalObjectivesEl.textContent = p.objectives;
      if (modalArchEl) modalArchEl.textContent = p.architecture;
      if (modalContribEl) modalContribEl.textContent = p.contribution;
      if (modalChallengesEl) modalChallengesEl.textContent = p.challenges;

      if (modalMediaEl) {
        if (p.screenshots && p.screenshots.length) {
          const gallery = document.createElement('div');
          gallery.className = 'modal-gallery';
          p.screenshots.forEach(shot => {
            const fig = document.createElement('figure');
            fig.className = 'modal-shot';
            const img = document.createElement('img');
            img.src = shot.src;
            img.alt = shot.alt || `${p.title} screenshot`;
            img.loading = 'lazy';
            img.decoding = 'async';
            const cap = document.createElement('figcaption');
            const label = document.createElement('span');
            label.textContent = shot.caption || 'Project Screenshot';
            const openLink = document.createElement('a');
            openLink.href = shot.src;
            openLink.target = '_blank';
            openLink.rel = 'noopener noreferrer';
            openLink.textContent = 'Open Full';
            cap.append(label, openLink);
            fig.append(img, cap);
            gallery.appendChild(fig);
          });
          modalMediaEl.replaceChildren(gallery);
        } else {
          const ph = document.createElement('div');
          ph.className = 'modal-screenshot-placeholder';
          const icon = document.createElement('i');
          icon.className = 'fas fa-image';
          icon.setAttribute('aria-hidden', 'true');
          const text = document.createElement('span');
          text.textContent = 'Screenshot placeholder: no verified UI or dashboard image is currently published for this project.';
          ph.append(icon, text);
          modalMediaEl.replaceChildren(ph);
        }
      }

      if (modalListEl) {
        const listItems = p.points.map(pt => {
          const li = document.createElement('li');
          const icon = document.createElement('i');
          icon.className = 'fas fa-check';
          icon.setAttribute('aria-hidden', 'true');
          const span = document.createElement('span');
          span.textContent = pt;
          li.append(icon, span);
          return li;
        });
        modalListEl.replaceChildren(...listItems);
      }

      if (modalTagsEl) {
        const tagSpans = p.tags.map(t => {
          const span = document.createElement('span');
          span.className = 'proj-tag';
          span.textContent = t;
          return span;
        });
        modalTagsEl.replaceChildren(...tagSpans);
      }

      if (modalGithubEl) {
        if (p.github) {
          modalGithubEl.href = p.github;
          modalGithubEl.hidden = false;
          modalGithubEl.style.display = '';
        } else {
          modalGithubEl.removeAttribute('href');
          modalGithubEl.hidden = true;
          modalGithubEl.style.display = 'none';
        }
      }

      if (modalDemoEl) {
        if (p.demo) {
          modalDemoEl.href = p.demo;
          modalDemoEl.hidden = false;
          modalDemoEl.style.display = '';
        } else {
          modalDemoEl.removeAttribute('href');
          modalDemoEl.hidden = true;
          modalDemoEl.style.display = 'none';
        }
      }

      if (modalStatusEl) {
        modalStatusEl.textContent = p.statusNote || '';
        modalStatusEl.hidden = !p.statusNote;
        modalStatusEl.style.display = p.statusNote ? '' : 'none';
      }

      projModal.classList.add('active');
      projModal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('modal-open');
      void projModal.offsetWidth;
      if (modalClose) {
        modalClose.focus();
        requestAnimationFrame(() => {
          if (projModal.classList.contains('active') && !projModal.contains(document.activeElement)) {
            modalClose.focus();
          }
        });
      }
    }

    function closeModal() {
      if (!projModal || !projModal.classList.contains('active')) return;
      projModal.classList.remove('active');
      projModal.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('modal-open');
      if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
        lastFocusedEl.focus();
      }
      lastFocusedEl = null;
    }

    if (projModal) {
      document.querySelectorAll('.proj-detail-btn').forEach(btn =>
        btn.addEventListener('click', () => openModal(btn.dataset.project)));
      if (modalClose) modalClose.addEventListener('click', closeModal);
      if (modalBack) modalBack.addEventListener('click', closeModal);
      projModal.addEventListener('click', e => { if (e.target === projModal) closeModal(); });
    }

    /* ── CERTIFICATE LIGHTBOX MODAL ── */
    let lastCertFocusedEl = null;
    const certModalTitleEl = document.getElementById('certModalTitle');
    const certModalMetaEl  = document.getElementById('certModalMeta');
    const certModalDescEl  = document.getElementById('certModalDesc');
    const certModalCodeEl  = document.getElementById('certModalCode');
    const certModalImgEl   = document.getElementById('certModalImg');
    const certModalLinkEl  = document.getElementById('certModalLink');
    const certModalVerifyEl = document.getElementById('certModalVerify');

    function openCertModal(card) {
      if (!card || !certModal) return;
      const img = card.querySelector('.cert-img-wrap img');
      const title = card.querySelector('.cert-body h3');
      const desc = card.querySelector('.cert-body p');
      const date = card.querySelector('.cert-date');
      const issuer = card.querySelector('.cert-issuer-badge');
      const code = card.dataset.code || '';
      const verifyUrl = card.dataset.verifyUrl || '';
      if (!img) return;

      lastCertFocusedEl = document.activeElement;
      if (certModalTitleEl) certModalTitleEl.textContent = title ? title.textContent : 'Certificate';
      if (certModalMetaEl) {
        const metaParts = [issuer ? issuer.textContent.trim() : '', date ? date.textContent.trim() : ''].filter(Boolean);
        certModalMetaEl.textContent = metaParts.join(' · ');
      }
      if (certModalDescEl) certModalDescEl.textContent = desc ? desc.textContent : '';
      if (certModalCodeEl) {
        certModalCodeEl.textContent = code;
        certModalCodeEl.hidden = !code;
        certModalCodeEl.style.display = code ? '' : 'none';
      }
      if (certModalImgEl) {
        certModalImgEl.src = img.getAttribute('src');
        certModalImgEl.alt = img.getAttribute('alt') || 'Certificate preview';
      }
      if (certModalLinkEl) certModalLinkEl.href = img.getAttribute('src');
      if (certModalVerifyEl) {
        if (verifyUrl) {
          certModalVerifyEl.href = verifyUrl;
          certModalVerifyEl.hidden = false;
          certModalVerifyEl.style.display = '';
        } else {
          certModalVerifyEl.removeAttribute('href');
          certModalVerifyEl.hidden = true;
          certModalVerifyEl.style.display = 'none';
        }
      }

      certModal.classList.add('active');
      certModal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('modal-open');
      void certModal.offsetWidth;
      if (certModalClose) {
        certModalClose.focus();
        requestAnimationFrame(() => {
          if (certModal.classList.contains('active') && !certModal.contains(document.activeElement)) {
            certModalClose.focus();
          }
        });
      }
    }

    function closeCertModal() {
      if (!certModal || !certModal.classList.contains('active')) return;
      certModal.classList.remove('active');
      certModal.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('modal-open');
      if (lastCertFocusedEl && typeof lastCertFocusedEl.focus === 'function') {
        lastCertFocusedEl.focus();
      }
      lastCertFocusedEl = null;
    }

    if (certModal) {
      document.querySelectorAll('.cert-preview-btn').forEach(btn => {
        btn.addEventListener('click', () => openCertModal(btn.closest('.cert-card')));
      });
      document.querySelectorAll('.cert-img-wrap').forEach(wrap => {
        wrap.addEventListener('click', () => openCertModal(wrap.closest('.cert-card')));
      });
      if (certModalClose) certModalClose.addEventListener('click', closeCertModal);
      if (certModalBack) certModalBack.addEventListener('click', closeCertModal);
      certModal.addEventListener('click', e => { if (e.target === certModal) closeCertModal(); });
    }

    /* ── GLOBAL KEYBOARD HANDLER (ESCAPE + MODAL FOCUS TRAPS) ── */
    document.addEventListener('keydown', e => {
      const activeModal = (projModal && projModal.classList.contains('active'))
        ? projModal
        : ((certModal && certModal.classList.contains('active')) ? certModal : null);

      if (e.key === 'Escape') {
        if (activeModal === projModal) { closeModal(); return; }
        if (activeModal === certModal) { closeCertModal(); return; }
        if (navMenu && navMenu.classList.contains('active')) {
          setMenuOpen(false);
          if (menuBtn) menuBtn.focus();
        }
      }

      if (e.key === 'Tab' && activeModal) {
        const focusables = getFocusables(activeModal);
        if (!focusables.length) return;
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    });

    /* ── COPY EMAIL BUTTON ── */
    if (copyEmailBtn) {
      copyEmailBtn.addEventListener('click', async () => {
        const email = copyEmailBtn.dataset.email || 'divyanshm989@gmail.com';
        try {
          await navigator.clipboard.writeText(email);
          copyEmailBtn.textContent = 'Copied!';
          copyEmailBtn.classList.add('copied');
          setTimeout(() => {
            copyEmailBtn.textContent = 'Copy';
            copyEmailBtn.classList.remove('copied');
          }, 1800);
        } catch {
          copyEmailBtn.textContent = email;
        }
      });
    }

    /* ── CONTACT FORM ── */
    if (contactForm && formBtn && formStatus) {
      const fieldEls = {
        name: document.getElementById('contactName'),
        email: document.getElementById('contactEmail'),
        subject: document.getElementById('contactSubject'),
        message: document.getElementById('contactMsg'),
        website: document.getElementById('contactWebsite')
      };
      const DEFAULT_BTN_HTML = '<i class="fas fa-paper-plane" aria-hidden="true"></i>Send Message';
      let isSubmitting = false;
      let csrfToken = '';
      let csrfPromise = null;
      let lastSubmittedSignature = '';
      let lastSubmittedAt = 0;

      function setFormStatus(type, text) {
        formStatus.textContent = text;
        formStatus.className = type ? `form-status ${type}` : 'form-status';
      }

      function clearFieldErrors() {
        ['name', 'email', 'subject', 'message'].forEach(key => {
          const el = fieldEls[key];
          if (!el) return;
          el.classList.remove('is-invalid');
          el.removeAttribute('aria-invalid');
        });
      }

      function applyFieldErrors(errors) {
        let firstInvalid = null;
        Object.entries(errors || {}).forEach(([key, msg]) => {
          const el = fieldEls[key];
          if (!el || !msg) return;
          el.classList.add('is-invalid');
          el.setAttribute('aria-invalid', 'true');
          if (!firstInvalid) firstInvalid = el;
        });
        if (firstInvalid) firstInvalid.focus();
      }

      function validateContactInputs(values) {
        const errors = {};
        if (!values.name) errors.name = 'Please enter your name.';
        else if (values.name.length < 2) errors.name = 'Name must be at least 2 characters.';
        else if (values.name.length > 100) errors.name = 'Name must not exceed 100 characters.';

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!values.email) errors.email = 'Please enter your email address.';
        else if (values.email.length > 150 || !emailPattern.test(values.email)) {
          errors.email = 'Please enter a valid email address.';
        }

        if (!values.subject) errors.subject = 'Please enter a subject.';
        else if (values.subject.length < 3) errors.subject = 'Subject must be at least 3 characters.';
        else if (values.subject.length > 200) errors.subject = 'Subject must not exceed 200 characters.';

        if (!values.message) errors.message = 'Please enter a message.';
        else if (values.message.length < 10) errors.message = 'Message must be at least 10 characters.';
        else if (values.message.length > 4000) errors.message = 'Message must not exceed 4000 characters.';

        return errors;
      }

      async function getCsrfToken(forceRefresh = false) {
        if (!forceRefresh && csrfToken) return csrfToken;
        if (!forceRefresh && csrfPromise) return csrfPromise;

        csrfPromise = (async () => {
          try {
            const res = await fetch('api/csrf.php', {
              method: 'GET',
              credentials: 'same-origin',
              headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return '';
            const body = await res.json();
            csrfToken = body && body.data && typeof body.data.csrf_token === 'string' ? body.data.csrf_token : '';
            return csrfToken;
          } catch {
            return '';
          } finally {
            csrfPromise = null;
          }
        })();

        return csrfPromise;
      }

      Object.values(fieldEls).forEach(el => {
        if (!el) return;
        el.addEventListener('focus', () => {
          if (window.location.protocol === 'http:' || window.location.protocol === 'https:') {
            getCsrfToken(false);
          }
        }, { once: true });
        el.addEventListener('input', () => {
          el.classList.remove('is-invalid');
          el.removeAttribute('aria-invalid');
        });
      });

      contactForm.addEventListener('submit', async e => {
        e.preventDefault();
        if (isSubmitting) return;

        clearFieldErrors();

        const payload = {
          name: (fieldEls.name ? fieldEls.name.value : '').trim(),
          email: (fieldEls.email ? fieldEls.email.value : '').trim(),
          subject: (fieldEls.subject ? fieldEls.subject.value : '').trim(),
          message: (fieldEls.message ? fieldEls.message.value : '').trim(),
          website: (fieldEls.website ? fieldEls.website.value : '').trim()
        };

        const clientErrors = validateContactInputs(payload);
        if (Object.keys(clientErrors).length > 0) {
          applyFieldErrors(clientErrors);
          setFormStatus('error', Object.values(clientErrors)[0]);
          return;
        }

        const signature = `${payload.email.toLowerCase()}|${payload.subject}|${payload.message}`;
        if (signature === lastSubmittedSignature && (Date.now() - lastSubmittedAt) < 120000) {
          setFormStatus('error', 'This message was already sent just now. Please wait before submitting again.');
          return;
        }

        if (window.location.protocol !== 'http:' && window.location.protocol !== 'https:') {
          setFormStatus('error', 'Contact form API requires local WampServer/HTTP hosting. Please email divyanshm989@gmail.com directly.');
          return;
        }

        isSubmitting = true;
        formBtn.disabled = true;
        formBtn.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i>Sending…';
        setFormStatus('', 'Sending your message…');

        const endpoint = contactForm.getAttribute('action') || 'api/contact.php';
        const postContact = async (token) => fetch(endpoint, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            ...(token ? { 'X-CSRF-Token': token } : {})
          },
          body: JSON.stringify(payload)
        });

        try {
          let token = await getCsrfToken(false);
          let res = await postContact(token);
          let data = await res.json().catch(() => null);

          if (res.status === 403 && data && data.data && data.data.code === 'csrf_invalid') {
            token = await getCsrfToken(true);
            res = await postContact(token);
            data = await res.json().catch(() => null);
          }

          if (res.ok && data && data.success) {
            lastSubmittedSignature = signature;
            lastSubmittedAt = Date.now();
            setFormStatus('success', `✓ ${data.message || "Message sent! I'll reply within 24 hours."}`);
            contactForm.reset();
          } else {
            if (data && data.data && data.data.errors) {
              applyFieldErrors(data.data.errors);
            }
            const serverMsg = (data && data.message)
              ? data.message
              : 'Unable to send your message right now. Please email divyanshm989@gmail.com.';
            setFormStatus('error', serverMsg);
          }
        } catch {
          setFormStatus('error', 'Network error while reaching the server. Please email me directly at divyanshm989@gmail.com.');
        } finally {
          isSubmitting = false;
          formBtn.disabled = false;
          formBtn.innerHTML = DEFAULT_BTN_HTML;
        }
      });
    }

    /* ── GITHUB PROFILE, REPOSITORIES & CONTRIBUTION GRAPH ── */
    const ghSection = document.getElementById('github');
    if (ghSection) {
      const GH_USERNAME = 'divyanshm-10';
      const GH_CACHE_KEY = 'dm_gh_dashboard_v1';
      const GH_CACHE_TTL = 60 * 60 * 1000; // 1 hour
      const GH_REFRESH_COOLDOWN = 30 * 1000;

      const GH_PRIORITY_ORDER = [
        'Career-Path-Recommendation-System-using-ML-Algorithms',
        'Tableau-Dashboard-Design-repository-',
        '-Student-Performance-Analysis',
        'JavaNexus',
        'Online-Book-Reading-Platform-',
        'H2H-E-Commerce-Website',
        'Divyansh-Maurya-Portfolio',
        '-Banking-System-in-Java',
        'ci-cd-jenkins-docker',
        'BookVerse-',
        'BASIC-JAVA-PROGRAMS'
      ];

      const GH_LANG_COLORS = {
        Java: '#b07219',
        Python: '#3572A5',
        JavaScript: '#f1e05a',
        TypeScript: '#3178c6',
        HTML: '#e34c26',
        CSS: '#563d7c',
        PHP: '#4F5D95',
        Hack: '#878787'
      };

      // Pre-verified public API snapshot (used for instant first render & offline/rate-limit fallback)
      const GH_SNAPSHOT = {
        user: {
          login: 'divyanshm-10',
          name: 'Divyansh Maurya',
          avatar_url: 'https://avatars.githubusercontent.com/u/250689527?v=4',
          html_url: 'https://github.com/divyanshm-10',
          location: 'Greater Noida, UP',
          bio: 'paying your way to success😊.\n"There is nothing impossible to\nthey who will try".☺️\n🚩 शीलम परम भूषणम्🚩',
          public_repos: 13,
          followers: 2,
          following: 0
        },
        repos: [
          {
            name: 'Career-Path-Recommendation-System-using-ML-Algorithms',
            html_url: 'https://github.com/divyanshm-10/Career-Path-Recommendation-System-using-ML-Algorithms',
            description: 'This repository showcases an interactive Tableau Dashboard designed to transform raw data into clear, meaningful, and actionable insights. The dashboard focuses on data storytelling, helping users quickly understand trends, KPIs, and performance metrics through visually appealing charts and filters.',
            language: 'CSS',
            stargazers_count: 0,
            forks_count: 0,
            size: 200,
            updated_at: '2026-06-24T17:49:57Z',
            pushed_at: '2026-06-24T17:48:23Z',
            has_pages: false
          },
          {
            name: 'Tableau-Dashboard-Design-repository-',
            html_url: 'https://github.com/divyanshm-10/Tableau-Dashboard-Design-repository-',
            description: 'This repository showcases an interactive Tableau Dashboard designed to transform raw data into clear, meaningful, and actionable insights. The dashboard focuses on data storytelling, helping users quickly understand trends, KPIs, and performance metrics through visually appealing charts and filters.',
            language: null,
            stargazers_count: 0,
            forks_count: 0,
            size: 1650,
            updated_at: '2026-04-07T10:53:02Z',
            pushed_at: '2026-04-07T10:52:53Z',
            has_pages: false
          },
          {
            name: '-Student-Performance-Analysis',
            html_url: 'https://github.com/divyanshm-10/-Student-Performance-Analysis',
            description: '📈Student Performance Analysis is a data analytics project that transforms raw academic data into clear, actionable insights. By analyzing students’ scores, attendance, and subject-wise performance, this project helps uncover hidden patterns that influence academic success.',
            language: 'HTML',
            stargazers_count: 0,
            forks_count: 0,
            size: 1010,
            updated_at: '2026-04-07T10:45:04Z',
            pushed_at: '2026-04-07T10:44:58Z',
            has_pages: false
          },
          {
            name: 'JavaNexus',
            html_url: 'https://github.com/divyanshm-10/JavaNexus',
            description: 'A complete Full Stack Java Development repository containing Java, JDBC, SQL, frontend, and project implementations.',
            language: 'Java',
            stargazers_count: 0,
            forks_count: 0,
            size: 17,
            updated_at: '2026-06-18T02:57:51Z',
            pushed_at: '2026-06-18T02:57:48Z',
            has_pages: false
          },
          {
            name: 'Online-Book-Reading-Platform-',
            html_url: 'https://github.com/divyanshm-10/Online-Book-Reading-Platform-',
            description: '📚 A web-based platform that allows users to read books digitally anytime and anywhere with a seamless and user-friendly experience.',
            language: 'PHP',
            stargazers_count: 0,
            forks_count: 0,
            size: 13,
            updated_at: '2026-04-07T10:56:14Z',
            pushed_at: '2026-04-07T10:56:06Z',
            has_pages: false
          },
          {
            name: 'H2H-E-Commerce-Website',
            html_url: 'https://github.com/divyanshm-10/H2H-E-Commerce-Website',
            description: 'A modern e-commerce web application that allows users to browse, select, and purchase products online with a smooth and user-friendly experience.',
            language: 'Java',
            stargazers_count: 0,
            forks_count: 0,
            size: 19740,
            updated_at: '2026-04-07T10:39:45Z',
            pushed_at: '2026-04-07T10:39:41Z',
            has_pages: false
          },
          {
            name: 'Divyansh-Maurya-Portfolio',
            html_url: 'https://github.com/divyanshm-10/Divyansh-Maurya-Portfolio',
            description: '"Portfolio website of Divyansh Maurya | B.Tech CSE | Web Developer & AI/ML Enthusiast showcasing projects and skills."',
            language: 'HTML',
            stargazers_count: 0,
            forks_count: 0,
            size: 11017,
            updated_at: '2026-05-29T17:26:15Z',
            pushed_at: '2026-05-29T17:26:10Z',
            has_pages: true
          },
          {
            name: '-Banking-System-in-Java',
            html_url: 'https://github.com/divyanshm-10/-Banking-System-in-Java',
            description: '💳 A Java-based banking system that enables users to perform core banking operations such as account creation, deposits, withdrawals, fund transfers, and transaction tracking.',
            language: 'Java',
            stargazers_count: 0,
            forks_count: 0,
            size: 11,
            updated_at: '2026-04-07T10:58:39Z',
            pushed_at: '2026-04-07T10:58:35Z',
            has_pages: false
          },
          {
            name: 'ci-cd-jenkins-docker',
            html_url: 'https://github.com/divyanshm-10/ci-cd-jenkins-docker',
            description: 'CI/CD Pipeline Automation using Jenkins and Docker. Built a Flask application, containerized it using Docker, and automated build and deployment workflows with Jenkins.',
            language: null,
            stargazers_count: 0,
            forks_count: 0,
            size: 0,
            updated_at: '2026-06-23T08:02:43Z',
            pushed_at: '2026-06-23T08:02:43Z',
            has_pages: false
          },
          {
            name: 'BookVerse-',
            html_url: 'https://github.com/divyanshm-10/BookVerse-',
            description: '📚 A digital universe of books, stories, characters, and ideas—bringing readers and knowledge together in one platform.📚',
            language: 'Hack',
            stargazers_count: 0,
            forks_count: 0,
            size: 93,
            updated_at: '2026-06-04T09:12:47Z',
            pushed_at: '2026-06-01T04:43:24Z',
            has_pages: false
          },
          {
            name: 'BASIC-JAVA-PROGRAMS',
            html_url: 'https://github.com/divyanshm-10/BASIC-JAVA-PROGRAMS',
            description: 'This repository contains a collection of Java programs designed to strengthen understanding of Core Java concepts.',
            language: 'Java',
            stargazers_count: 0,
            forks_count: 0,
            size: 173,
            updated_at: '2026-04-07T11:00:14Z',
            pushed_at: '2026-04-07T11:00:07Z',
            has_pages: false
          },
          {
            name: 'Divyanshm-10',
            html_url: 'https://github.com/divyanshm-10/Divyanshm-10',
            description: null,
            language: null,
            stargazers_count: 0,
            forks_count: 0,
            size: 24,
            updated_at: '2026-07-10T08:09:22Z',
            pushed_at: '2026-12-03T14:23:54Z',
            has_pages: false
          },
          {
            name: 'comic-creator.',
            html_url: 'https://github.com/divyanshm-10/comic-creator.',
            description: null,
            language: null,
            stargazers_count: 0,
            forks_count: 0,
            size: 0,
            updated_at: '2026-10-18T10:49:41Z',
            pushed_at: '2026-10-18T10:46:52Z',
            has_pages: false
          }
        ],
        activeContribDays: [
          ['2025-12-20', 1, 1],
          ['2026-01-10', 13, 4],
          ['2026-04-07', 18, 4],
          ['2026-05-22', 14, 4],
          ['2026-05-29', 4, 2],
          ['2026-06-01', 1, 1],
          ['2026-06-10', 1, 1],
          ['2026-06-18', 1, 1],
          ['2026-06-23', 1, 1],
          ['2026-06-24', 1, 1],
          ['2026-07-10', 12, 4],
          ['2026-10-18', 1, 1]
        ],
        contribTotal: 68
      };

      function buildSnapshotContributions() {
        const lookup = new Map(GH_SNAPSHOT.activeContribDays.map(([d, c, l]) => [d, { count: c, level: l }]));
        const end = new Date('2026-12-03T00:00:00Z');
        const start = new Date('2025-11-30T00:00:00Z');
        const days = [];
        for (let dt = new Date(start); dt <= end; dt.setUTCDate(dt.getUTCDate() + 1)) {
          const iso = dt.toISOString().slice(0, 10);
          const hit = lookup.get(iso);
          days.push({ date: iso, count: hit ? hit.count : 0, level: hit ? hit.level : 0 });
        }
        return { total: { lastYear: GH_SNAPSHOT.contribTotal }, contributions: days };
      }

      const ghDom = {
        avatar: document.getElementById('ghAvatar'),
        name: document.getElementById('ghProfileName'),
        handle: document.getElementById('ghProfileHandle'),
        bio: document.getElementById('ghProfileBio'),
        location: document.getElementById('ghProfileLocation'),
        syncStatus: document.getElementById('ghSyncStatus'),
        statRepos: document.getElementById('ghStatRepos'),
        statFollowers: document.getElementById('ghStatFollowers'),
        statFollowing: document.getElementById('ghStatFollowing'),
        statContribs: document.getElementById('ghStatContribs'),
        profileCta: document.getElementById('ghProfileCta'),
        refreshBtn: document.getElementById('ghRefreshBtn'),
        alertBanner: document.getElementById('ghAlertBanner'),
        alertText: document.getElementById('ghAlertText'),
        langBar: document.getElementById('ghLangBar'),
        langList: document.getElementById('ghLangList'),
        langSub: document.getElementById('ghLangSub'),
        langBadge: document.getElementById('ghLangCountBadge'),
        contribSummary: document.getElementById('ghContribSummary'),
        contribFigure: document.getElementById('ghContribFigure'),
        contribMonths: document.getElementById('ghHeatmapMonths'),
        contribGrid: document.getElementById('ghContribGrid'),
        repoFilters: [...document.querySelectorAll('.gh-filter-btn')],
        repoMeta: document.getElementById('ghRepoMeta'),
        repoGrid: document.getElementById('ghRepoGrid'),
        emptyState: document.getElementById('ghEmptyState'),
        emptyText: document.getElementById('ghEmptyText')
      };

      let ghState = {
        user: GH_SNAPSHOT.user,
        repos: GH_SNAPSHOT.repos,
        contributions: buildSnapshotContributions(),
        source: 'snapshot',
        filter: 'priority',
        lastManualSync: 0,
        syncInFlight: null
      };

      function isSafeGitHubUrl(url) {
        if (typeof url !== 'string') return false;
        try {
          const u = new URL(url);
          return u.protocol === 'https:' && (u.hostname === 'github.com' || u.hostname === 'avatars.githubusercontent.com');
        } catch {
          return false;
        }
      }

      function formatGhDate(isoStr) {
        if (!isoStr) return 'Recently';
        const d = new Date(isoStr);
        if (Number.isNaN(d.getTime())) return 'Recently';
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
      }

      function setSyncStatus(mode, text) {
        if (!ghDom.syncStatus) return;
        ghDom.syncStatus.className = 'gh-status-pill';
        if (mode === 'live') ghDom.syncStatus.classList.add('is-live');
        if (mode === 'fallback') ghDom.syncStatus.classList.add('is-fallback');
        ghDom.syncStatus.textContent = text;
      }

      function renderGitHubProfile(user, contribTotal) {
        if (!user) return;
        if (ghDom.name) ghDom.name.textContent = user.name || user.login || GH_USERNAME;
        if (ghDom.handle) {
          ghDom.handle.textContent = `@${user.login || GH_USERNAME}`;
          if (isSafeGitHubUrl(user.html_url)) ghDom.handle.href = user.html_url;
        }
        if (ghDom.profileCta && isSafeGitHubUrl(user.html_url)) {
          ghDom.profileCta.href = user.html_url;
        }
        if (ghDom.avatar && isSafeGitHubUrl(user.avatar_url)) {
          ghDom.avatar.src = user.avatar_url;
        }
        if (ghDom.bio) {
          ghDom.bio.textContent = (user.bio || '').trim() || 'Computer Science student & Full Stack Developer building software and data analytics projects.';
        }
        if (ghDom.location) {
          ghDom.location.innerHTML = '<i class="fas fa-location-dot" aria-hidden="true"></i>';
          ghDom.location.append(document.createTextNode(user.location || 'India'));
        }
        if (ghDom.statRepos) ghDom.statRepos.textContent = typeof user.public_repos === 'number' ? String(user.public_repos) : '0';
        if (ghDom.statFollowers) ghDom.statFollowers.textContent = typeof user.followers === 'number' ? String(user.followers) : '0';
        if (ghDom.statFollowing) ghDom.statFollowing.textContent = typeof user.following === 'number' ? String(user.following) : '0';
        if (ghDom.statContribs) {
          ghDom.statContribs.textContent = typeof contribTotal === 'number' ? String(contribTotal) : '—';
        }
      }

      function renderGitHubLanguages(repos) {
        if (!ghDom.langBar || !ghDom.langList) return;
        ghDom.langBar.innerHTML = '';
        ghDom.langList.innerHTML = '';

        const counts = new Map();
        let detectedTotal = 0;
        (repos || []).forEach(r => {
          if (r && r.language) {
            counts.set(r.language, (counts.get(r.language) || 0) + 1);
            detectedTotal++;
          }
        });

        if (ghDom.langBadge) ghDom.langBadge.textContent = `${(repos || []).length} Public Repos`;
        if (detectedTotal === 0) {
          if (ghDom.langSub) ghDom.langSub.textContent = 'No primary programming languages detected across public repositories.';
          return;
        }

        const sorted = [...counts.entries()].sort((a, b) => b[1] - a[1]);
        if (ghDom.langSub) {
          ghDom.langSub.textContent = `${sorted.length} primary languages across ${detectedTotal} code-indexed public repositories`;
        }

        sorted.forEach(([lang, count]) => {
          const color = GH_LANG_COLORS[lang] || '#38bdf8';
          const seg = document.createElement('span');
          seg.className = 'gh-lang-seg';
          seg.style.width = `${(count / detectedTotal) * 100}%`;
          seg.style.background = color;
          seg.title = `${lang}: ${count} ${count === 1 ? 'repository' : 'repositories'}`;
          ghDom.langBar.appendChild(seg);

          const li = document.createElement('li');
          li.className = 'gh-lang-item';
          const dot = document.createElement('span');
          dot.className = 'gh-lang-dot';
          dot.style.background = color;
          const nameSpan = document.createElement('span');
          nameSpan.textContent = lang;
          const countSpan = document.createElement('span');
          countSpan.className = 'gh-lang-count';
          countSpan.textContent = `${count} ${count === 1 ? 'repo' : 'repos'}`;
          li.append(dot, nameSpan, countSpan);
          ghDom.langList.appendChild(li);
        });
      }

      function renderGitHubHeatmap(contribData) {
        if (!ghDom.contribGrid || !ghDom.contribMonths) return;
        ghDom.contribGrid.innerHTML = '';
        ghDom.contribMonths.innerHTML = '';

        const days = contribData && Array.isArray(contribData.contributions) ? contribData.contributions : [];
        const total = contribData && contribData.total && typeof contribData.total.lastYear === 'number'
          ? contribData.total.lastYear
          : days.reduce((acc, d) => acc + (d.count || 0), 0);

        if (ghDom.contribSummary) {
          ghDom.contribSummary.textContent = `${total} public contributions recorded over the last 12 months`;
        }
        if (ghDom.contribFigure) {
          ghDom.contribFigure.setAttribute('aria-label', `GitHub public contribution heatmap for ${GH_USERNAME} showing ${total} public contributions over the last 12 months`);
        }

        if (!days.length) {
          const msg = document.createElement('span');
          msg.className = 'gh-contrib-caption';
          msg.textContent = 'Contribution timeline unavailable right now.';
          ghDom.contribGrid.appendChild(msg);
          return;
        }

        // Align first column cleanly with Sunday = 0
        const firstDay = new Date(`${days[0].date}T00:00:00Z`);
        const padStart = Number.isNaN(firstDay.getTime()) ? 0 : firstDay.getUTCDay();
        for (let p = 0; p < padStart; p++) {
          const spacer = document.createElement('span');
          spacer.className = 'gh-day';
          spacer.setAttribute('data-level', '0');
          spacer.style.visibility = 'hidden';
          ghDom.contribGrid.appendChild(spacer);
        }

        const weekMonths = new Map();
        days.forEach((entry, idx) => {
          const cellIndex = padStart + idx;
          const weekCol = Math.floor(cellIndex / 7);
          const d = new Date(`${entry.date}T00:00:00Z`);
          if (!Number.isNaN(d.getTime()) && d.getUTCDate() <= 7 && !weekMonths.has(weekCol)) {
            weekMonths.set(weekCol, d.toLocaleDateString('en-US', { month: 'short', timeZone: 'UTC' }));
          }

          const cell = document.createElement('span');
          cell.className = 'gh-day';
          cell.setAttribute('data-level', String(Math.max(0, Math.min(4, entry.level || 0))));
          const countLabel = entry.count === 1 ? '1 contribution' : `${entry.count || 0} contributions`;
          cell.title = `${entry.date}: ${countLabel}`;
          ghDom.contribGrid.appendChild(cell);
        });

        const totalCols = Math.ceil((padStart + days.length) / 7);
        let lastMonthLabel = '';
        for (let c = 0; c < totalCols; c++) {
          const mSpan = document.createElement('span');
          const label = weekMonths.get(c) || '';
          if (label && label !== lastMonthLabel) {
            mSpan.textContent = label;
            lastMonthLabel = label;
          }
          ghDom.contribMonths.appendChild(mSpan);
        }
      }

      function filterRepositories(repos, mode) {
        const list = Array.isArray(repos) ? [...repos] : [];
        if (!list.length) return [];

        if (mode === 'priority') {
          const prioritized = [];
          GH_PRIORITY_ORDER.forEach(name => {
            const match = list.find(r => r && r.name === name);
            if (match) prioritized.push(match);
          });
          return prioritized.slice(0, 6);
        }

        if (mode === 'recent') {
          return list
            .filter(r => r && (r.description || r.size > 0))
            .sort((a, b) => new Date(b.pushed_at || b.updated_at || 0) - new Date(a.pushed_at || a.updated_at || 0))
            .slice(0, 6);
        }

        return list.sort((a, b) => new Date(b.updated_at || 0) - new Date(a.updated_at || 0));
      }

      function renderGitHubRepos(repos, mode) {
        if (!ghDom.repoGrid || !ghDom.emptyState) return;
        ghDom.repoGrid.innerHTML = '';

        const filtered = filterRepositories(repos, mode);
        const totalPublic = Array.isArray(repos) ? repos.length : 0;

        if (ghDom.repoMeta) {
          ghDom.repoMeta.textContent = filtered.length
            ? `Showing ${filtered.length} of ${totalPublic} public repositories`
            : `0 of ${totalPublic} repositories`;
        }

        if (!filtered.length) {
          ghDom.emptyState.hidden = false;
          return;
        }
        ghDom.emptyState.hidden = true;

        filtered.forEach(repo => {
          const card = document.createElement('article');
          card.className = 'gh-repo-card';

          const top = document.createElement('div');
          top.className = 'gh-repo-top';

          const titleWrap = document.createElement('div');
          titleWrap.className = 'gh-repo-title-wrap';
          const icon = document.createElement('i');
          icon.className = 'fas fa-code-branch';
          icon.setAttribute('aria-hidden', 'true');

          const titleLink = document.createElement('a');
          titleLink.className = 'gh-repo-name';
          titleLink.textContent = repo.name || 'Unnamed repository';
          if (isSafeGitHubUrl(repo.html_url)) {
            titleLink.href = repo.html_url;
            titleLink.target = '_blank';
            titleLink.rel = 'noopener noreferrer';
          }
          titleWrap.append(icon, titleLink);
          top.appendChild(titleWrap);

          const isPriority = GH_PRIORITY_ORDER.slice(0, 3).includes(repo.name);
          if (isPriority || repo.has_pages) {
            const badge = document.createElement('span');
            badge.className = 'gh-repo-badge';
            badge.textContent = repo.has_pages ? 'Live Pages' : 'Featured';
            top.appendChild(badge);
          }

          const desc = document.createElement('p');
          desc.className = 'gh-repo-desc';
          desc.textContent = (repo.description || '').trim() || 'Public GitHub repository without a summary description yet.';

          const meta = document.createElement('div');
          meta.className = 'gh-repo-meta';

          const stats = document.createElement('div');
          stats.className = 'gh-repo-stats';

          const langStat = document.createElement('span');
          langStat.className = 'gh-repo-stat';
          const langDot = document.createElement('span');
          langDot.className = 'gh-lang-dot';
          langDot.style.background = GH_LANG_COLORS[repo.language] || 'var(--muted)';
          const langText = repo.language || (repo.name === 'Tableau-Dashboard-Design-repository-' ? 'Tableau (.twb)' : 'Unspecified');
          langStat.append(langDot, document.createTextNode(langText));

          const starStat = document.createElement('span');
          starStat.className = 'gh-repo-stat';
          starStat.title = `${repo.stargazers_count || 0} stars`;
          const starIcon = document.createElement('i');
          starIcon.className = 'far fa-star';
          starIcon.setAttribute('aria-hidden', 'true');
          starStat.append(starIcon, document.createTextNode(String(repo.stargazers_count || 0)));

          const updatedSpan = document.createElement('span');
          updatedSpan.className = 'gh-repo-updated';
          updatedSpan.textContent = `Updated ${formatGhDate(repo.pushed_at || repo.updated_at)}`;

          stats.append(langStat, starStat, updatedSpan);

          const link = document.createElement('a');
          link.className = 'gh-repo-link';
          link.textContent = 'View Repo ';
          const extIcon = document.createElement('i');
          extIcon.className = 'fas fa-arrow-up-right-from-square';
          extIcon.setAttribute('aria-hidden', 'true');
          link.appendChild(extIcon);
          if (isSafeGitHubUrl(repo.html_url)) {
            link.href = repo.html_url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
          }

          meta.append(stats, link);
          card.append(top, desc, meta);
          ghDom.repoGrid.appendChild(card);
        });
      }

      function renderGitHubDashboard(nextState) {
        ghState = { ...ghState, ...nextState };
        const contribTotal = ghState.contributions && ghState.contributions.total
          ? ghState.contributions.total.lastYear
          : GH_SNAPSHOT.contribTotal;
        renderGitHubProfile(ghState.user, contribTotal);
        renderGitHubLanguages(ghState.repos);
        renderGitHubHeatmap(ghState.contributions);
        renderGitHubRepos(ghState.repos, ghState.filter);
      }

      function readGhCache() {
        try {
          const raw = localStorage.getItem(GH_CACHE_KEY);
          if (!raw) return null;
          const parsed = JSON.parse(raw);
          if (!parsed || !parsed.fetchedAt || !parsed.user || !Array.isArray(parsed.repos)) return null;
          return parsed;
        } catch {
          return null;
        }
      }

      function writeGhCache(payload) {
        try {
          localStorage.setItem(GH_CACHE_KEY, JSON.stringify({ ...payload, fetchedAt: Date.now() }));
        } catch {}
      }

      async function fetchJsonWithTimeout(url, headers = {}) {
        const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const timer = controller ? setTimeout(() => controller.abort(), 8000) : null;
        try {
          const res = await fetch(url, {
            headers,
            signal: controller ? controller.signal : undefined
          });
          if (!res.ok) {
            const err = new Error(`HTTP ${res.status}`);
            err.status = res.status;
            throw err;
          }
          return await res.json();
        } finally {
          if (timer) clearTimeout(timer);
        }
      }

      async function syncGitHubData(force = false) {
        const cached = readGhCache();
        if (!force && cached && (Date.now() - cached.fetchedAt) < GH_CACHE_TTL) {
          const ageMins = Math.max(1, Math.round((Date.now() - cached.fetchedAt) / 60000));
          setSyncStatus('live', `Cached GitHub API · ${ageMins}m ago`);
          if (ghDom.alertBanner) ghDom.alertBanner.hidden = true;
          renderGitHubDashboard({ ...cached, source: 'cache' });
          return { source: 'cache', ok: true };
        }

        if (force && (Date.now() - ghState.lastManualSync) < GH_REFRESH_COOLDOWN && ghState.source === 'live') {
          setSyncStatus('live', 'Live GitHub API · Just synced');
          return { source: 'cooldown', ok: true };
        }

        if (ghState.syncInFlight) return ghState.syncInFlight;

        if (force) ghState.lastManualSync = Date.now();
        setSyncStatus('syncing', 'Syncing with GitHub…');
        if (ghDom.refreshBtn) ghDom.refreshBtn.disabled = true;

        ghState.syncInFlight = (async () => {
          try {
            const ghHeaders = { Accept: 'application/vnd.github+json' };
            const [userData, repoList, contribResult] = await Promise.all([
              fetchJsonWithTimeout(`https://api.github.com/users/${GH_USERNAME}`, ghHeaders),
              fetchJsonWithTimeout(`https://api.github.com/users/${GH_USERNAME}/repos?sort=updated&per_page=100`, ghHeaders),
              fetchJsonWithTimeout(`https://github-contributions-api.jogruber.de/v4/${GH_USERNAME}?y=last`)
                .catch(() => null)
            ]);

            const cleanPayload = {
              user: userData,
              repos: Array.isArray(repoList) ? repoList : [],
              contributions: contribResult || ghState.contributions
            };
            writeGhCache(cleanPayload);
            renderGitHubDashboard({ ...cleanPayload, source: 'live' });
            setSyncStatus('live', 'Live GitHub API · Synced');
            if (ghDom.alertBanner) ghDom.alertBanner.hidden = true;
            return { source: 'live', ok: true };
          } catch (err) {
            const isRateLimited = err && (err.status === 403 || err.status === 429);
            const fallbackData = cached || {
              user: GH_SNAPSHOT.user,
              repos: GH_SNAPSHOT.repos,
              contributions: buildSnapshotContributions()
            };
            renderGitHubDashboard({ ...fallbackData, source: 'fallback' });
            setSyncStatus('fallback', isRateLimited ? 'Rate-limited · Snapshot active' : 'Offline · Snapshot active');
            if (ghDom.alertBanner && ghDom.alertText) {
              ghDom.alertText.textContent = isRateLimited
                ? 'GitHub unauthenticated API rate limit reached — showing verified cached/snapshot data.'
                : 'Unable to reach live GitHub API — showing verified public snapshot.';
              ghDom.alertBanner.hidden = false;
            }
            return { source: 'fallback', ok: false, error: err ? err.message : 'Request failed' };
          } finally {
            ghState.syncInFlight = null;
            if (ghDom.refreshBtn) ghDom.refreshBtn.disabled = false;
          }
        })();

        return ghState.syncInFlight;
      }

      // Repository filter tabs
      ghDom.repoFilters.forEach(btn => {
        btn.addEventListener('click', () => {
          const filter = btn.dataset.ghFilter || 'priority';
          ghDom.repoFilters.forEach(b => {
            const active = b === btn;
            b.classList.toggle('active', active);
            b.setAttribute('aria-pressed', String(active));
          });
          ghState.filter = filter;
          renderGitHubRepos(ghState.repos, filter);
        });
      });

      if (ghDom.refreshBtn) {
        ghDom.refreshBtn.addEventListener('click', () => {
          syncGitHubData(true);
        });
      }

      // Initial render from cache or verified snapshot (zero CLS / instant paint)
      const initialCache = readGhCache();
      if (initialCache && (Date.now() - initialCache.fetchedAt) < GH_CACHE_TTL) {
        const ageMins = Math.max(1, Math.round((Date.now() - initialCache.fetchedAt) / 60000));
        renderGitHubDashboard({ ...initialCache, source: 'cache' });
        setSyncStatus('live', `Cached GitHub API · ${ageMins}m ago`);
      } else {
        renderGitHubDashboard({
          user: GH_SNAPSHOT.user,
          repos: GH_SNAPSHOT.repos,
          contributions: buildSnapshotContributions(),
          source: 'snapshot'
        });
        setSyncStatus('snapshot', 'Verified Snapshot · Syncing on view');
      }

      // Lazy live sync when user scrolls near #github (or immediately if #github hash is targeted)
      if ('IntersectionObserver' in window) {
        const ghObs = new IntersectionObserver(entries => {
          if (entries.some(e => e.isIntersecting)) {
            ghObs.disconnect();
            syncGitHubData(false);
          }
        }, { rootMargin: '350px 0px' });
        ghObs.observe(ghSection);
      } else {
        syncGitHubData(false);
      }
      if (window.location.hash === '#github') {
        syncGitHubData(false);
      }
    }

    // ══════════════════════════════════════════════
    // RESUME DOCUMENT PREVIEW & FALLBACK HANDLER
    // ══════════════════════════════════════════════
    {
      const RESUME_PDF_PATH = 'divyansh_12.pdf';
      const resumeSection = document.getElementById('resume');
      const previewArea = document.getElementById('resumePreviewArea');
      const pdfFrame = document.getElementById('resumePdfFrame');
      const fallbackBox = document.getElementById('resumeFallback');
      const fallbackMsg = document.getElementById('resumeFallbackMsg');
      const statusBadge = document.getElementById('resumePdfStatus');
      const toggleBtn = document.getElementById('resumeFallbackToggle');
      const restoreBtn = document.getElementById('resumeRestoreFrame');

      if (resumeSection && previewArea && pdfFrame && fallbackBox) {
        const defaultMsg = fallbackMsg
          ? (fallbackMsg.dataset.defaultMsg || fallbackMsg.textContent.trim())
          : '';
        let pdfVerified = false;
        let pdfError = false;
        let verifyStarted = false;

        function setStatus(mode, label) {
          if (!statusBadge) return;
          statusBadge.className = 'resume-pdf-status';
          if (mode === 'ready') statusBadge.classList.add('is-ready');
          if (mode === 'error') statusBadge.classList.add('is-error');
          statusBadge.textContent = label;
        }

        function showFallback(isError, customMsg) {
          previewArea.classList.add('is-fallback');
          previewArea.classList.toggle('is-error', Boolean(isError));
          pdfFrame.hidden = Boolean(isError);
          if (fallbackMsg) {
            fallbackMsg.textContent = customMsg || defaultMsg;
          }
          if (toggleBtn) {
            toggleBtn.setAttribute('aria-pressed', 'true');
            const labelSpan = toggleBtn.querySelector('span');
            if (labelSpan) labelSpan.textContent = isError ? 'PDF Unavailable' : 'Show Preview';
          }
          if (restoreBtn) {
            restoreBtn.hidden = Boolean(isError);
          }
        }

        function showInlinePreview() {
          if (pdfError) return;
          previewArea.classList.remove('is-fallback', 'is-error');
          pdfFrame.hidden = false;
          if (fallbackMsg) fallbackMsg.textContent = defaultMsg;
          if (toggleBtn) {
            toggleBtn.setAttribute('aria-pressed', 'false');
            const labelSpan = toggleBtn.querySelector('span');
            if (labelSpan) labelSpan.textContent = 'Preview Help';
          }
          if (restoreBtn) restoreBtn.hidden = true;
        }

        function handlePdfUnavailable(reasonMsg) {
          pdfError = true;
          setStatus('error', 'PDF Unavailable');
          showFallback(
            true,
            reasonMsg || 'The resume PDF (divyansh_12.pdf) could not be loaded inline. Please use View Resume to open it in a new tab or Download Resume below.'
          );
        }

        async function verifyPdfAvailability() {
          if (verifyStarted) return;
          verifyStarted = true;

          // Skip HEAD check on file:// origin to avoid browser CORS blocks
          if (window.location.protocol !== 'http:' && window.location.protocol !== 'https:') {
            setStatus('ready', '1 Page · PDF Ready');
            return;
          }

          setStatus('checking', 'Verifying PDF…');
          const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
          const timer = controller ? setTimeout(() => controller.abort(), 5000) : null;
          try {
            const res = await fetch(RESUME_PDF_PATH, {
              method: 'HEAD',
              cache: 'no-store',
              signal: controller ? controller.signal : undefined
            });
            if (!res.ok) {
              handlePdfUnavailable(`Resume PDF returned status HTTP ${res.status}. You can still open it in a new tab or download it directly below.`);
              return;
            }
            pdfVerified = true;
            const len = Number(res.headers.get('content-length') || 0);
            const sizeKb = len > 0 ? ` · ${Math.round(len / 1024)} KB` : '';
            setStatus('ready', `1 Page · Ready${sizeKb}`);
          } catch {
            handlePdfUnavailable();
          } finally {
            if (timer) clearTimeout(timer);
          }
        }

        pdfFrame.addEventListener('error', () => {
          handlePdfUnavailable();
        });

        pdfFrame.addEventListener('load', () => {
          if (!pdfError && !pdfVerified && window.location.protocol !== 'http:' && window.location.protocol !== 'https:') {
            setStatus('ready', '1 Page · PDF Ready');
          }
        });

        if (toggleBtn) {
          toggleBtn.addEventListener('click', () => {
            if (previewArea.classList.contains('is-fallback') && !pdfError) {
              showInlinePreview();
            } else {
              showFallback(
                pdfError,
                pdfError
                  ? undefined
                  : 'Having trouble viewing the embedded PDF? Open divyansh_12.pdf in a dedicated browser tab or download a copy below.'
              );
            }
          });
        }

        if (restoreBtn) {
          restoreBtn.addEventListener('click', () => {
            showInlinePreview();
          });
        }

        if ('IntersectionObserver' in window) {
          const resumeObs = new IntersectionObserver(entries => {
            if (entries.some(e => e.isIntersecting)) {
              resumeObs.disconnect();
              verifyPdfAvailability();
            }
          }, { rootMargin: '300px 0px' });
          resumeObs.observe(resumeSection);
        } else {
          verifyPdfAvailability();
        }

        if (window.location.hash === '#resume') {
          verifyPdfAvailability();
        }
      }
    }
