# AI Fraud Detection System for Government Payments

A comprehensive web application that uses Artificial Intelligence and Machine Learning to detect fraud in government payments. The system identifies fake beneficiaries, duplicate salaries, and suspicious transactions.

## 🚀 Features

### Core Capabilities
- **Fake Beneficiary Detection**: Identify fraudulent beneficiaries using AI-powered validation
- **Duplicate Salary Detection**: Find duplicate salary payments using fuzzy matching algorithms
- **Transaction Anomaly Detection**: Detect suspicious transactions using machine learning
- **Real-time Alerts**: Instant notifications for high-risk activities
- **Comprehensive Reports**: Generate detailed fraud reports with actionable insights
- **Audit Trail**: Complete tracking of all system activities

### Technology Stack
- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5, Chart.js
- **Backend**: PHP 7.4+ with PDO
- **Database**: MySQL 5.7+
- **ML Service**: Python 3.8+, Flask, Scikit-learn, XGBoost
- **Integration**: REST API architecture

## 📋 System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Python 3.8 or higher
- Apache/Nginx web server (XAMPP/WAMP for Windows)
- cURL extension enabled in PHP
- Modern web browser (Chrome, Firefox, Edge)

## 🛠️ Installation Guide

### Step 1: Setup Database

1. Start your MySQL server (via XAMPP/WAMP)
2. Open phpMyAdmin or MySQL command line
3. Import the database schema:
```bash
mysql -u root -p < database/schema.sql
```

4. Import sample data (optional):
```bash
mysql -u root -p < database/sample_data.sql
```

### Step 2: Configure Database Connection

Edit `includes/database.php` and update database credentials if needed:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ai_fraud_detection');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Step 3: Setup Python ML Service

1. Navigate to the ml_service directory:
```bash
cd ml_service
```

2. Create a virtual environment (recommended):
```bash
python -m venv venv
```

3. Activate the virtual environment:
   - **Windows**: `venv\Scripts\activate`
   - **Linux/Mac**: `source venv/bin/activate`

4. Install required packages:
```bash
pip install -r requirements.txt
```

5. Start the ML service:
```bash
python app.py
```

The ML service will start on `http://localhost:5000`

### Step 4: Configure Web Server

#### Using XAMPP/WAMP:
1. Copy the entire project folder to your htdocs directory:
   - **XAMPP**: `C:\xampp\htdocs\ai_fraud_detection`
   - **WAMP**: `C:\wamp64\www\ai_fraud_detection`

2. Ensure Apache and MySQL are running

3. Access the application at:
   - Landing Page: `http://localhost/ai_fraud_detection/frontend/index.php`
   - Admin Panel: `http://localhost/ai_fraud_detection/admin/dashboard.php`

#### Using PHP Built-in Server:
```bash
cd c:\Users\Hp\Desktop\Ai_fruad
php -S localhost:8000
```

Access at: `http://localhost:8000/frontend/index.php`

## 🔐 Default Login Credentials

**Admin Account:**
- Username: `admin`
- Password: `admin123`
- Role: Admin

⚠️ **Important**: Change the default password after first login!

## 📁 Project Structure

```
ai_fraud_detection/
├── frontend/                  # Landing page and assets
│   ├── index.php             # Beautiful landing page
│   ├── login.php             # Login page
│   ├── logout.php            # Logout handler
│   └── assets/
│       ├── css/
│       │   ├── style.css     # Landing page styles
│       │   └── admin.css     # Admin panel styles
│       └── js/
│           ├── main.js       # Landing page JavaScript
│           ├── dashboard.js  # Dashboard functionality
│           └── charts.js     # Chart.js configurations
│
├── admin/                     # Admin panel pages
│   ├── dashboard.php         # Main dashboard
│   ├── beneficiaries.php     # Beneficiary management
│   ├── transactions.php      # Transaction monitoring
│   ├── salaries.php          # Salary duplicate checker
│   ├── reports.php           # Fraud reports
│   └── users.php             # User management
│
├── api/                       # REST API endpoints
│   ├── auth.php              # Authentication API
│   ├── beneficiaries.php     # Beneficiary CRUD + ML scan
│   ├── transactions.php      # Transaction management + analysis
│   ├── salaries.php          # Salary management + duplicate check
│   └── reports.php           # Reports and statistics
│
├── ml_service/                # Python ML service
│   ├── app.py                # Flask REST API server
│   ├── models/
│   │   ├── fraud_detection.py        # Fake beneficiary detector
│   │   ├── duplicate_detector.py     # Duplicate salary detector
│   │   └── anomaly_detector.py       # Transaction anomaly detector
│   ├── requirements.txt      # Python dependencies
│   └── trained_models/       # Serialized ML models
│
├── includes/                  # PHP includes
│   ├── database.php          # Database connection
│   ├── session.php           # Session management
│   └── functions.php         # Helper functions
│
└── database/                  # Database files
    ├── schema.sql            # Database schema
    └── sample_data.sql       # Sample data
```

## 🎯 How to Use

### 1. Access the Landing Page
Visit `http://localhost/ai_fraud_detection/frontend/index.php` to see the beautiful landing page with system overview and statistics.

### 2. Login to Admin Panel
Click "Login to Dashboard" or visit `http://localhost/ai_fraud_detection/admin/dashboard.php`

### 3. Monitor Dashboard
View real-time statistics, fraud trends, and recent alerts on the dashboard.

### 4. Manage Beneficiaries
- View all beneficiaries with risk scores
- Perform bulk ML scans to detect fake beneficiaries
- Add new beneficiaries
- Filter by risk level

### 5. Monitor Transactions
- View all transactions with risk flags
- Analyze individual transactions with ML
- Filter by risk level and payment type

### 6. Check Salary Duplicates
- View all salary records
- Run duplicate detection algorithm
- Review flagged duplicates

### 7. Generate Reports
- View all fraud reports
- Filter by severity and status
- Export reports (CSV/PDF)

## 🔧 API Endpoints

### Authentication
- `POST /api/auth.php?action=login` - User login
- `POST /api/auth.php?action=logout` - User logout
- `GET /api/auth.php?action=me` - Get current user

### Beneficiaries
- `GET /api/beneficiaries.php` - List beneficiaries
- `POST /api/beneficiaries.php?action=scan` - Scan single beneficiary
- `POST /api/beneficiaries.php?action=bulk-scan` - Bulk scan all beneficiaries

### Transactions
- `GET /api/transactions.php` - List transactions
- `POST /api/transactions.php?action=analyze` - Analyze transaction

### Salaries
- `GET /api/salaries.php` - List salaries
- `POST /api/salaries.php?action=check-duplicates` - Check for duplicates

### Reports
- `GET /api/reports.php?action=dashboard` - Get dashboard statistics
- `GET /api/reports.php?action=reports` - Get fraud reports

### ML Service
- `GET /api/model-health` - Check ML service health
- `POST /api/detect-fake-beneficiary` - Detect fake beneficiary
- `POST /api/detect-duplicates` - Detect duplicate salaries
- `POST /api/detect-anomalies` - Detect transaction anomalies

## 🤖 ML Models

### 1. Fraud Detection Model
- **Purpose**: Detect fake beneficiaries
- **Algorithm**: XGBoost / Rule-based scoring
- **Features**: BVN validation, account patterns, registration timing, contact verification
- **Output**: Risk score (0-100%), risk level, risk factors

### 2. Duplicate Detector
- **Purpose**: Find duplicate salary entries
- **Algorithm**: Fuzzy matching + similarity scoring
- **Features**: Name similarity, account matching, amount comparison, department overlap
- **Output**: Duplicate pairs, confidence score, matched fields

### 3. Anomaly Detector
- **Purpose**: Detect suspicious transactions
- **Algorithm**: Statistical analysis + pattern recognition
- **Features**: Amount deviation, frequency patterns, timing analysis
- **Output**: Anomaly score, deviation percentage, alert level

## 🎨 UI Features

### Landing Page
- Animated gradient hero section
- Floating background animations
- Feature cards with icons
- Statistics counter animation
- Smooth scroll navigation
- Responsive design

### Admin Panel
- Modern sidebar navigation
- Interactive charts (Chart.js)
- Real-time data updates
- Color-coded risk badges
- Responsive data tables
- Quick action buttons

## 🔒 Security Features

- Password hashing (bcrypt)
- Session management with timeout
- CSRF token protection
- Role-based access control (RBAC)
- SQL injection prevention (PDO prepared statements)
- XSS protection (input sanitization)
- Audit trail logging
- IP address tracking

## 🐛 Troubleshooting

### ML Service Not Connecting
1. Ensure Python is running: `python ml_service/app.py`
2. Check if port 5000 is available
3. Verify ML service URL in database: `SELECT * FROM system_settings WHERE setting_key='ml_service_url'`

### Database Connection Error
1. Verify MySQL is running
2. Check database credentials in `includes/database.php`
3. Ensure database `ai_fraud_detection` exists

### Page Not Loading
1. Check Apache/PHP is running
2. Verify file paths are correct
3. Check PHP error logs
4. Ensure all PHP extensions are enabled (especially PDO, cURL)

### Charts Not Displaying
1. Check internet connection (Chart.js loads from CDN)
2. Verify JavaScript files are loading
3. Check browser console for errors

## 📊 Sample Data

The system includes sample data with:
- 15 beneficiaries (mix of legitimate and fraudulent)
- 15 transactions (various risk levels)
- 14 salary records (with intentional duplicates)
- 6 fraud reports
- 4 audit log entries

## 🔄 Future Enhancements

- Email notifications for fraud alerts
- PDF report generation
- Advanced user management
- Two-factor authentication
- Mobile app integration
- Real-time WebSocket updates
- Export to Excel
- Advanced filtering and search
- Machine learning model retraining
- API rate limiting

## 📝 License

This project is created for educational and demonstration purposes.

## 👨‍💻 Support

For issues or questions:
- Check the troubleshooting section
- Review PHP error logs
- Check browser console for JavaScript errors
- Verify all services are running (Apache, MySQL, Python ML service)

## 🎓 Learning Resources

- PHP Documentation: https://www.php.net/docs.php
- MySQL Documentation: https://dev.mysql.com/doc/
- Flask Documentation: https://flask.palletsprojects.com/
- Scikit-learn: https://scikit-learn.org/
- Chart.js: https://www.chartjs.org/

---

**Built with ❤️ for Government Payment Security**

*AI Fraud Detection System © 2026*
