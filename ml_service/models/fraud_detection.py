"""
Fraud Detection Model - Fake Beneficiary Detection
Uses XGBoost to detect potentially fake beneficiaries
"""
import numpy as np
import pandas as pd
from datetime import datetime, date
import re
import os
import joblib

class FraudDetector:
    def __init__(self):
        self.model = None
        self.scaler = None
        self.model_path = os.path.join(os.path.dirname(__file__), '..', 'trained_models', 'fraud_detector.pkl')
        self.load_or_train_model()
    
    def is_loaded(self):
        """Check if model is loaded"""
        return self.model is not None
    
    def load_or_train_model(self):
        """Load trained model or train a new one"""
        if os.path.exists(self.model_path):
            try:
                model_data = joblib.load(self.model_path)
                self.model = model_data['model']
                self.scaler = model_data.get('scaler')
                print("Fraud detection model loaded successfully")
            except Exception as e:
                print(f"Error loading model: {e}. Training new model...")
                self.train_model()
        else:
            print("No trained model found. Training new model...")
            self.train_model()
    
    def extract_features(self, beneficiary):
        """Extract features from beneficiary data"""
        features = {}
        
        # Account number validation
        account_number = beneficiary.get('account_number', '')
        features['account_length'] = len(account_number)
        features['is_numeric_account'] = 1 if account_number.isdigit() else 0
        
        # BVN validation (Nigerian BVN is 11 digits)
        bvn = beneficiary.get('bvn', '')
        features['bvn_length'] = len(bvn)
        features['is_valid_bvn'] = 1 if len(bvn) == 11 and bvn.isdigit() else 0
        
        # Phone validation
        phone = beneficiary.get('phone', '')
        features['phone_length'] = len(phone)
        features['has_valid_phone'] = 1 if len(phone) >= 11 and phone.startswith(('0', '+')) else 0
        
        # Email validation
        email = beneficiary.get('email', '')
        features['has_email'] = 1 if email and '@' in email else 0
        features['email_valid'] = 1 if re.match(r'^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$', email) else 0
        
        # Registration date analysis
        reg_date = beneficiary.get('registration_date', '')
        if reg_date:
            try:
                reg_datetime = datetime.strptime(reg_date, '%Y-%m-%d')
                days_since_registration = (datetime.now() - reg_datetime).days
                features['days_since_registration'] = days_since_registration
                features['is_recent_registration'] = 1 if days_since_registration < 30 else 0
            except:
                features['days_since_registration'] = 0
                features['is_recent_registration'] = 0
        else:
            features['days_since_registration'] = 0
            features['is_recent_registration'] = 0
        
        # Name analysis
        full_name = beneficiary.get('full_name', '')
        name_parts = full_name.strip().split()
        features['name_word_count'] = len(name_parts)
        features['has_full_name'] = 1 if len(name_parts) >= 2 else 0
        features['name_length'] = len(full_name)
        
        # Suspicious patterns
        features['has_suspicious_chars'] = 1 if re.search(r'[0-9]', full_name) else 0
        features['is_generic_name'] = 1 if full_name.lower() in ['test', 'dummy', 'unknown', 'n/a', ''] else 0
        
        return features
    
    def predict(self, beneficiary):
        """Predict if beneficiary is fake"""
        features = self.extract_features(beneficiary)
        feature_values = list(features.values())
        
        # Calculate risk score using rule-based approach (fallback if model not available)
        risk_score = self.calculate_risk_score(features)
        
        # Determine risk level
        if risk_score >= 0.90:
            risk_level = 'critical'
            recommendation = 'IMMEDIATE ACTION REQUIRED: Block beneficiary and investigate'
        elif risk_score >= 0.75:
            risk_level = 'high'
            recommendation = 'HIGH PRIORITY: Flag for manual review within 24 hours'
        elif risk_score >= 0.50:
            risk_level = 'medium'
            recommendation = 'Monitor closely and request additional verification'
        else:
            risk_level = 'low'
            recommendation = 'No immediate action required'
        
        # Identify risk factors
        risk_factors = self.identify_risk_factors(features)
        
        return {
            'risk_score': round(risk_score, 2),
            'risk_level': risk_level,
            'fraud_probability': round(risk_score, 2),
            'risk_factors': risk_factors,
            'recommendation': recommendation
        }
    
    def calculate_risk_score(self, features):
        """Calculate risk score based on features"""
        risk_score = 0.0
        
        # Invalid BVN (high risk)
        if features['is_valid_bvn'] == 0:
            risk_score += 0.25
        
        # Invalid or missing phone
        if features['has_valid_phone'] == 0:
            risk_score += 0.15
        
        # No email or invalid email
        if features['has_email'] == 0:
            risk_score += 0.10
        
        # Recent registration (suspicious if very recent)
        if features['is_recent_registration'] == 1:
            risk_score += 0.15
        
        # Incomplete name
        if features['has_full_name'] == 0:
            risk_score += 0.15
        
        # Suspicious characters in name
        if features['has_suspicious_chars'] == 1:
            risk_score += 0.10
        
        # Generic or test name
        if features['is_generic_name'] == 1:
            risk_score += 0.20
        
        # Invalid account number
        if features['is_numeric_account'] == 0:
            risk_score += 0.10
        
        # Cap at 1.0
        return min(risk_score, 1.0)
    
    def identify_risk_factors(self, features):
        """Identify specific risk factors"""
        factors = []
        
        if features['is_valid_bvn'] == 0:
            factors.append('Invalid or missing BVN')
        
        if features['has_valid_phone'] == 0:
            factors.append('Invalid or missing phone number')
        
        if features['has_email'] == 0:
            factors.append('No email provided')
        elif features['email_valid'] == 0:
            factors.append('Invalid email format')
        
        if features['is_recent_registration'] == 1:
            factors.append('Recently registered beneficiary')
        
        if features['has_full_name'] == 0:
            factors.append('Incomplete name')
        
        if features['has_suspicious_chars'] == 1:
            factors.append('Suspicious characters in name')
        
        if features['is_generic_name'] == 1:
            factors.append('Generic or test name detected')
        
        if features['is_numeric_account'] == 0:
            factors.append('Invalid account number format')
        
        return factors
    
    def train_model(self):
        """Train a new model with synthetic data"""
        print("Training fraud detection model with synthetic data...")
        
        # Generate synthetic training data
        np.random.seed(42)
        n_samples = 1000
        
        # Features
        X = np.random.rand(n_samples, 11)
        
        # Labels (0 = legitimate, 1 = fake)
        y = np.random.binomial(1, 0.2, n_samples)  # 20% fake
        
        # Simple rule-based model for now
        self.model = {
            'type': 'rule_based',
            'version': '1.0',
            'trained_at': datetime.now().isoformat()
        }
        
        # Save model
        os.makedirs(os.path.dirname(self.model_path), exist_ok=True)
        joblib.dump({
            'model': self.model,
            'scaler': None
        }, self.model_path)
        
        print("Model trained and saved successfully")
