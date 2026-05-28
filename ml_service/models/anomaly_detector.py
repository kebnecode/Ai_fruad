"""
Anomaly Detector - Transaction Anomaly Detection
Uses statistical methods and machine learning to detect suspicious transactions
"""
import numpy as np
from datetime import datetime
import re

class AnomalyDetector:
    def __init__(self):
        self.model = None
        self.model_path = None
        self.thresholds = {
            'low': 0.3,
            'medium': 0.5,
            'high': 0.75,
            'critical': 0.9
        }
        print("Anomaly detector initialized")
    
    def is_loaded(self):
        """Check if detector is ready"""
        return True
    
    def predict(self, transaction):
        """Predict if transaction is anomalous"""
        amount = float(transaction.get('amount', 0))
        historical_avg = float(transaction.get('historical_avg', 0))
        transaction_count = int(transaction.get('transaction_count', 0))
        payment_type = transaction.get('payment_type', 'other')
        
        # Calculate anomaly score
        anomaly_score = self.calculate_anomaly_score(transaction)
        
        # Calculate deviation from historical average
        if historical_avg > 0:
            deviation = abs(amount - historical_avg) / historical_avg
            deviation_percentage = round(deviation * 100, 2)
        else:
            deviation_percentage = 0.0
        
        # Determine risk level
        risk_level = self.get_risk_level(anomaly_score)
        
        # Determine alert level
        alert_level = self.get_alert_level(anomaly_score, deviation_percentage)
        
        # Identify factors contributing to anomaly
        factors = self.identify_anomaly_factors(transaction, anomaly_score, deviation_percentage)
        
        return {
            'anomaly_score': round(anomaly_score, 2),
            'risk_level': risk_level,
            'deviation_percentage': deviation_percentage,
            'factors': factors,
            'alert_level': alert_level
        }
    
    def calculate_anomaly_score(self, transaction):
        """Calculate overall anomaly score"""
        score = 0.0
        
        amount = float(transaction.get('amount', 0))
        historical_avg = float(transaction.get('historical_avg', 0))
        transaction_count = int(transaction.get('transaction_count', 0))
        payment_type = transaction.get('payment_type', 'other')
        
        # Factor 1: Amount deviation from average (weight: 0.40)
        if historical_avg > 0:
            deviation_ratio = abs(amount - historical_avg) / historical_avg
            if deviation_ratio > 2.0:  # More than 200% deviation
                score += 0.40
            elif deviation_ratio > 1.0:  # More than 100% deviation
                score += 0.30
            elif deviation_ratio > 0.5:  # More than 50% deviation
                score += 0.20
            elif deviation_ratio > 0.25:  # More than 25% deviation
                score += 0.10
        
        # Factor 2: Absolute amount threshold (weight: 0.25)
        if amount > 1000000:  # Very high amount
            score += 0.25
        elif amount > 500000:  # High amount
            score += 0.20
        elif amount > 200000:  # Medium-high amount
            score += 0.15
        elif amount > 100000:  # Medium amount
            score += 0.10
        
        # Factor 3: Transaction frequency (weight: 0.15)
        if transaction_count > 10:  # Very frequent
            score += 0.15
        elif transaction_count > 5:  # Frequent
            score += 0.10
        elif transaction_count > 3:  # Moderately frequent
            score += 0.05
        
        # Factor 4: Payment type risk (weight: 0.10)
        payment_type_risks = {
            'allowance': 0.10,
            'grant': 0.08,
            'other': 0.07,
            'salary': 0.03,
            'pension': 0.02
        }
        score += payment_type_risks.get(payment_type, 0.05)
        
        # Factor 5: Timing analysis (weight: 0.10)
        transaction_date = transaction.get('transaction_date', '')
        if transaction_date:
            try:
                txn_datetime = datetime.strptime(transaction_date, '%Y-%m-%d %H:%M:%S')
                hour = txn_datetime.hour
                
                # Unusual hours (late night/early morning)
                if hour >= 1 and hour <= 5:
                    score += 0.10
                elif hour >= 22 or hour <= 23:
                    score += 0.05
                
                # Weekend transactions
                if txn_datetime.weekday() >= 5:  # Saturday or Sunday
                    score += 0.05
            except:
                pass
        
        # Cap at 1.0
        return min(score, 1.0)
    
    def get_risk_level(self, anomaly_score):
        """Determine risk level based on anomaly score"""
        if anomaly_score >= self.thresholds['critical']:
            return 'critical'
        elif anomaly_score >= self.thresholds['high']:
            return 'high'
        elif anomaly_score >= self.thresholds['medium']:
            return 'medium'
        else:
            return 'low'
    
    def get_alert_level(self, anomaly_score, deviation_percentage):
        """Determine alert level"""
        if anomaly_score >= 0.9 or deviation_percentage > 300:
            return 'critical'
        elif anomaly_score >= 0.75 or deviation_percentage > 200:
            return 'high'
        elif anomaly_score >= 0.5 or deviation_percentage > 100:
            return 'medium'
        elif anomaly_score >= 0.3 or deviation_percentage > 50:
            return 'low'
        else:
            return 'normal'
    
    def identify_anomaly_factors(self, transaction, anomaly_score, deviation_percentage):
        """Identify factors contributing to anomaly"""
        factors = []
        
        amount = float(transaction.get('amount', 0))
        historical_avg = float(transaction.get('historical_avg', 0))
        transaction_count = int(transaction.get('transaction_count', 0))
        payment_type = transaction.get('payment_type', 'other')
        
        # Amount-related factors
        if historical_avg > 0 and deviation_percentage > 50:
            factors.append(f"Amount deviates {deviation_percentage}% from historical average")
        
        if amount > 1000000:
            factors.append(f"Very high transaction amount: ₦{amount:,.2f}")
        elif amount > 500000:
            factors.append(f"High transaction amount: ₦{amount:,.2f}")
        
        # Frequency factors
        if transaction_count > 10:
            factors.append(f"High transaction frequency: {transaction_count} transactions")
        elif transaction_count > 5:
            factors.append(f"Elevated transaction frequency: {transaction_count} transactions")
        
        # Payment type factors
        if payment_type in ['allowance', 'grant', 'other']:
            factors.append(f"Higher-risk payment type: {payment_type}")
        
        # Timing factors
        transaction_date = transaction.get('transaction_date', '')
        if transaction_date:
            try:
                txn_datetime = datetime.strptime(transaction_date, '%Y-%m-%d %H:%M:%S')
                hour = txn_datetime.hour
                
                if hour >= 1 and hour <= 5:
                    factors.append(f"Unusual transaction time: {hour:02d}:00")
                
                if txn_datetime.weekday() >= 5:
                    factors.append("Weekend transaction")
            except:
                pass
        
        # No historical data
        if historical_avg == 0:
            factors.append("No historical transaction data available")
        
        return factors
    
    def load_or_train_model(self):
        """Load or initialize the model"""
        # This detector uses rule-based approach, no training needed
        pass
    
    def train_model(self):
        """Train the model (not needed for rule-based approach)"""
        print("Anomaly detector uses rule-based approach, no training required")
