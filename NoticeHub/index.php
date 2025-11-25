<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NoticeHub | Enterprise Notification Platform</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --primary-light: #3b82f6;
            --secondary: #475569;
            --accent: #06b6d4;
            --light: #f8fafc;
            --dark: #0f172a;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gray: #64748b;
            --light-gray: #e2e8f0;
            --border: #cbd5e1;
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --elevated-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
        }
        
        body {
            background-color: #ffffff;
            color: var(--dark);
            line-height: 1.6;
            font-size: 16px;
            overflow-x: hidden;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
        }
        
        /* Header Styles */
        header {
            background-color: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid var(--border);
        }
        
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
        }
        
        .logo {
            display: flex;
            align-items: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
        }
        
        .logo i {
            margin-right: 10px;
            font-size: 1.75rem;
        }
        
        .nav-links {
            display: flex;
            list-style: none;
        }
        
        .nav-links li {
            margin-left: 32px;
        }
        
        .nav-links a {
            text-decoration: none;
            color: var(--secondary);
            font-weight: 500;
            font-size: 0.95rem;
            transition: color 0.2s ease;
            position: relative;
        }
        
        .nav-links a:hover {
            color: var(--primary);
        }
        
        .nav-links a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -4px;
            left: 0;
            background-color: var(--primary);
            transition: width 0.3s ease;
        }
        
        .nav-links a:hover::after {
            width: 100%;
        }
        
        .auth-buttons {
            display: flex;
            gap: 12px;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
            border: none;
        }
        
        .btn-outline {
            border: 1px solid var(--primary);
            color: var(--primary);
            background: transparent;
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
            border: 1px solid var(--primary);
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .mobile-menu {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--secondary);
        }
        
        /* Hero Section */
        .hero {
            padding: 120px 0 100px;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 50%;
            height: 100%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" fill="%233b82f6" opacity="0.05"><polygon points="0,0 100,100 0,100"/></svg>');
            background-size: cover;
        }
        
        .hero-content {
            max-width: 600px;
            position: relative;
            z-index: 1;
        }
        
        .hero h1 {
            font-size: 3.25rem;
            margin-bottom: 20px;
            line-height: 1.1;
            font-weight: 700;
            color: var(--dark);
        }
        
        .hero p {
            font-size: 1.125rem;
            margin-bottom: 32px;
            color: var(--secondary);
            max-width: 540px;
        }
        
        .hero-buttons {
            display: flex;
            gap: 16px;
            margin-top: 32px;
        }
        
        .hero .btn {
            padding: 14px 28px;
            font-size: 1rem;
        }
        
        .btn-light {
            background: white;
            color: var(--primary);
            border: 1px solid white;
            box-shadow: var(--card-shadow);
        }
        
        .btn-light:hover {
            background: transparent;
            color: var(--primary);
            border-color: var(--primary);
        }
        
        /* Trusted By Section */
        .trusted-by {
            padding: 40px 0;
            background: white;
            border-bottom: 1px solid var(--border);
        }
        
        .trusted-by p {
            text-align: center;
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 24px;
            font-weight: 500;
        }
        
        .trusted-logos {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 40px;
            opacity: 0.6;
        }
        
        .trusted-logos span {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--secondary);
        }
        
        /* Features Section */
        .section {
            padding: 100px 0;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 64px;
        }
        
        .section-title h2 {
            font-size: 2.5rem;
            color: var(--dark);
            margin-bottom: 16px;
            font-weight: 700;
        }
        
        .section-title p {
            color: var(--gray);
            max-width: 600px;
            margin: 0 auto;
            font-size: 1.125rem;
        }
        
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 32px;
        }
        
        .feature-card {
            background: white;
            border-radius: 12px;
            padding: 32px;
            box-shadow: var(--card-shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid var(--border);
        }
        
        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--elevated-shadow);
        }
        
        .feature-icon {
            width: 64px;
            height: 64px;
            background: var(--light);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
            color: var(--primary);
            font-size: 1.5rem;
        }
        
        .feature-card h3 {
            font-size: 1.375rem;
            margin-bottom: 16px;
            font-weight: 600;
        }
        
        .feature-card p {
            color: var(--gray);
            font-size: 1rem;
        }
        
        /* How It Works */
        .how-it-works {
            background: var(--light);
        }
        
        .steps {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 24px;
        }
        
        .step {
            flex: 1;
            min-width: 240px;
            text-align: center;
            padding: 32px 20px;
        }
        
        .step-number {
            width: 48px;
            height: 48px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 1.25rem;
            font-weight: 700;
        }
        
        .step h3 {
            margin-bottom: 16px;
            font-weight: 600;
        }
        
        .step p {
            color: var(--gray);
        }
        
        /* About Us Section */
        .about-us {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 64px;
            align-items: center;
        }
        
        .about-content h2 {
            font-size: 2.25rem;
            margin-bottom: 24px;
            color: var(--dark);
            font-weight: 700;
        }
        
        .about-content p {
            margin-bottom: 20px;
            color: var(--gray);
            line-height: 1.7;
        }
        
        .about-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            margin-top: 40px;
        }
        
        .stat {
            text-align: center;
            padding: 24px 16px;
            background: white;
            border-radius: 8px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 8px;
        }
        
        .stat-label {
            color: var(--gray);
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .about-image {
            position: relative;
        }
        
        .about-image img {
            width: 100%;
            border-radius: 12px;
            box-shadow: var(--elevated-shadow);
        }
        
        .image-overlay {
            position: absolute;
            bottom: -20px;
            right: -20px;
            background: white;
            color: var(--dark);
            padding: 24px;
            border-radius: 12px;
            width: 70%;
            box-shadow: var(--elevated-shadow);
            border: 1px solid var(--border);
        }
        
        .image-overlay h3 {
            margin-bottom: 12px;
            font-weight: 600;
        }
        
        .image-overlay p {
            color: var(--gray);
            font-size: 0.95rem;
        }
        
        /* CTA Section */
        .cta {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            text-align: center;
            padding: 100px 0;
            border-radius: 0;
        }
        
        .cta h2 {
            font-size: 2.5rem;
            margin-bottom: 20px;
            font-weight: 700;
        }
        
        .cta p {
            max-width: 600px;
            margin: 0 auto 32px;
            opacity: 0.9;
            font-size: 1.125rem;
        }
        
        /* Footer */
        footer {
            background: var(--dark);
            color: white;
            padding: 80px 0 40px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 48px;
            margin-bottom: 48px;
        }
        
        .footer-column h3 {
            font-size: 1.25rem;
            margin-bottom: 24px;
            position: relative;
            padding-bottom: 12px;
            font-weight: 600;
        }
        
        .footer-column h3::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 40px;
            height: 3px;
            background: var(--primary);
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 12px;
        }
        
        .footer-links a {
            color: #94a3b8;
            text-decoration: none;
            transition: color 0.2s ease;
            font-size: 0.95rem;
        }
        
        .footer-links a:hover {
            color: white;
        }
        
        .social-links {
            display: flex;
            gap: 16px;
            margin-top: 24px;
        }
        
        .social-links a {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            transition: background 0.3s ease;
        }
        
        .social-links a:hover {
            background: var(--primary);
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 40px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: #94a3b8;
            font-size: 0.9rem;
        }
        
        /* Responsive Styles */
        @media (max-width: 992px) {
            .hero h1 {
                font-size: 2.75rem;
            }
            
            .nav-links {
                display: none;
            }
            
            .mobile-menu {
                display: block;
            }
            
            .auth-buttons {
                display: none;
            }
            
            .about-us {
                grid-template-columns: 1fr;
                gap: 48px;
            }
            
            .image-overlay {
                position: relative;
                bottom: 0;
                right: 0;
                width: 100%;
                margin-top: 24px;
            }
        }
        
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2.25rem;
            }
            
            .hero p {
                font-size: 1rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .section-title h2 {
                font-size: 2rem;
            }
            
            .about-stats {
                grid-template-columns: 1fr;
            }
            
            .trusted-logos {
                gap: 24px;
            }
        }
        
        @media (max-width: 576px) {
            .hero {
                padding: 100px 0 80px;
            }
            
            .section {
                padding: 80px 0;
            }
            
            .container {
                padding: 0 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <nav class="navbar">
                <a href="index.php" class="logo">
                    <i class="fas fa-bullhorn"></i>
                    <span>NoticeHub</span>
                </a>
                
                <ul class="nav-links">
                    <li><a href="#features">Features</a></li>
                    <li><a href="#how-it-works">How It Works</a></li>
                    <li><a href="#about-us">About Us</a></li>
                    <li><a href="#pricing">Pricing</a></li>
                </ul>
                
                <div class="auth-buttons">
                    <a href="login.php" class="btn btn-outline">Log In</a>
                    <a href="signup.php" class="btn btn-primary">Get Started</a>
                </div>
                
                <div class="mobile-menu">
                    <i class="fas fa-bars"></i>
                </div>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1>Streamline Organizational Communication</h1>
                <p>NoticeHub is the enterprise-grade platform for centralized notifications, memos, and announcements. Enhance engagement with secure, real-time communication.</p>
                <div class="hero-buttons">
                    <a href="signup.php" class="btn btn-primary">Start Free Trial</a>
                    <a href="#" class="btn btn-light">
                        <i class="fas fa-play-circle"></i> Watch Demo
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Trusted By Section -->
    <section class="trusted-by">
        <div class="container">
            <p>Trusted by forward-thinking organizations</p>
            <div class="trusted-logos">
                <span>TechCorp</span>
                <span>InnovateCo</span>
                <span>Global Solutions</span>
                <span>Enterprise Inc</span>
                <span>NextGen Systems</span>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="section" id="features">
        <div class="container">
            <div class="section-title">
                <h2>Enterprise-Grade Features</h2>
                <p>Designed for security, scalability, and seamless user experience</p>
            </div>
            
            <div class="features">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Advanced Security</h3>
                    <p>Role-based access control, end-to-end encryption, and compliance with industry security standards to protect your sensitive communications.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <h3>Real-time Delivery</h3>
                    <p>Instant notification delivery with read receipts and engagement tracking. Never miss critical updates with our reliable delivery system.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3>Advanced Analytics</h3>
                    <p>Comprehensive dashboards with engagement metrics, response rates, and notification performance to optimize your communication strategy.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <h3>Seamless Integration</h3>
                    <p>Connect with your existing tools through our REST API. Supports Slack, Microsoft Teams, and custom webhook integrations.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <h3>Multi-channel Delivery</h3>
                    <p>Reach your audience through in-app notifications, email, SMS, and push notifications based on priority and user preferences.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-users-cog"></i>
                    </div>
                    <h3>Granular Permissions</h3>
                    <p>Define custom roles with precise permissions for administrators, managers, and team members to maintain organizational hierarchy.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="section how-it-works" id="how-it-works">
        <div class="container">
            <div class="section-title">
                <h2>Streamlined Workflow</h2>
                <p>Simple, efficient process for organizational communication</p>
            </div>
            
            <div class="steps">
                <div class="step">
                    <div class="step-number">1</div>
                    <h3>Create & Categorize</h3>
                    <p>Administrators create notifications with rich content and assign to relevant categories and user groups.</p>
                </div>
                
                <div class="step">
                    <div class="step-number">2</div>
                    <h3>Target & Deliver</h3>
                    <p>Notifications are delivered to targeted user groups through selected channels with priority settings.</p>
                </div>
                
                <div class="step">
                    <div class="step-number">3</div>
                    <h3>Engage & Respond</h3>
                    <p>Users interact with notifications through likes, comments, and feedback to foster two-way communication.</p>
                </div>
                
                <div class="step">
                    <div class="step-number">4</div>
                    <h3>Analyze & Optimize</h3>
                    <p>Track engagement metrics and response rates to continuously improve your communication strategy.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- About Us Section -->
    <section class="section" id="about-us">
        <div class="container">
            <div class="section-title">
                <h2>About NoticeHub</h2>
                <p>Enterprise communication reimagined for the modern workplace</p>
            </div>
            
            <div class="about-us">
                <div class="about-content">
                    <h2>Redefining Organizational Communication</h2>
                    <p>Founded in 2018, NoticeHub emerged from the need to solve fragmented communication in large organizations. We observed that critical information was getting lost across multiple platforms, leading to decreased productivity and engagement.</p>
                    <p>Our platform centralizes all organizational communication while maintaining the security and scalability required by enterprise clients. Today, we serve over 1,200 organizations worldwide, from growing startups to Fortune 500 companies.</p>
                    <p>NoticeHub is built on three core principles: security without compromise, intuitive user experience, and actionable insights through data analytics.</p>
                    
                    <div class="about-stats">
                        <div class="stat">
                            <div class="stat-number">1,200+</div>
                            <div class="stat-label">Enterprise Clients</div>
                        </div>
                        <div class="stat">
                            <div class="stat-number">3M+</div>
                            <div class="stat-label">Daily Active Users</div>
                        </div>
                        <div class="stat">
                            <div class="stat-number">99.9%</div>
                            <div class="stat-label">Uptime SLA</div>
                        </div>
                    </div>
                </div>
                
                <div class="about-image">
                    <img src="https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1170&q=80" alt="NoticeHub Team Collaboration">
                    <div class="image-overlay">
                        <h3>Our Mission</h3>
                        <p>To eliminate communication barriers in organizations through secure, intuitive technology that enhances productivity and engagement.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <h2>Ready to Transform Your Communication?</h2>
            <p>Join industry leaders who trust NoticeHub for their critical organizational communication needs.</p>
            <a href="signup.php" class="btn btn-light">Start Your Free Trial</a>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>NoticeHub</h3>
                    <p>Enterprise-grade notification platform for secure, scalable organizational communication.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-github"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="footer-column">
                    <h3>Product</h3>
                    <ul class="footer-links">
                        <li><a href="#">Features</a></li>
                        <li><a href="#">Solutions</a></li>
                        <li><a href="#">Pricing</a></li>
                        <li><a href="#">API</a></li>
                        <li><a href="#">Documentation</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Company</h3>
                    <ul class="footer-links">
                        <li><a href="#">About Us</a></li>
                        <li><a href="#">Careers</a></li>
                        <li><a href="#">Blog</a></li>
                        <li><a href="#">Press</a></li>
                        <li><a href="#">Partners</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Support</h3>
                    <ul class="footer-links">
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Contact Us</a></li>
                        <li><a href="#">Status</a></li>
                        <li><a href="#">Security</a></li>
                        <li><a href="#">Compliance</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2023 NoticeHub, Inc. All rights reserved. | <a href="#" style="color: #94a3b8;">Privacy Policy</a> | <a href="#" style="color: #94a3b8;">Terms of Service</a></p>
            </div>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
        document.querySelector('.mobile-menu').addEventListener('click', function() {
            const navLinks = document.querySelector('.nav-links');
            navLinks.style.display = navLinks.style.display === 'flex' ? 'none' : 'flex';
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                
                const targetId = this.getAttribute('href');
                if(targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if(targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                    
                    // Close mobile menu if open
                    if(window.innerWidth <= 992) {
                        document.querySelector('.nav-links').style.display = 'none';
                    }
                }
            });
        });
    </script>
</body>
</html>