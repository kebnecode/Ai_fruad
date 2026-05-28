from flask import Flask, request, jsonify
from flask_cors import CORS
import numpy as np
import pandas as pd
import joblib
import os
from datetime import datetime

# Import ML models
from models.fraud_detection import FraudDetector
from models.duplicate_detector import DuplicateDetector
from models.anomaly_detector import AnomalyDetector

app = Flask(__name__)
CORS(app)

# Initialize models
fraud_detector = FraudDetector()
duplicate_detector = DuplicateDetector()
anomaly_detector = AnomalyDetector()

# Health check endpoint
@app.route('/api/model-health', methods=['GET'])
def model_health():
    """Check if ML models are loaded and ready"""
    return jsonify({
        'status': 'healthy',
        'models': {
            'fraud_detection': fraud_detector.is_loaded(),
            'duplicate_detection': duplicate_detector.is_loaded(),
            'anomaly_detection': anomaly_detector.is_loaded()
        },
        'timestamp': datetime.now().isoformat()
    })

# Fake Beneficiary Detection
@app.route('/api/detect-fake-beneficiary', methods=['POST'])
def detect_fake_beneficiary():
    """Detect if a beneficiary is potentially fake"""
    try:
        data = request.json
        
        if not data:
            return jsonify({'error': 'No data provided'}), 400
        
        # Extract features
        features = {
            'account_number': data.get('account_number', ''),
            'bvn': data.get('bvn', ''),
            'phone': data.get('phone', ''),
            'email': data.get('email', ''),
            'registration_date': data.get('registration_date', ''),
            'full_name': data.get('full_name', ''),
            'bank_name': data.get('bank_name', '')
        }
        
        # Run detection
        result = fraud_detector.predict(features)
        
        return jsonify({
            'success': True,
            'risk_score': float(result['risk_score']),
            'risk_level': result['risk_level'],
            'fraud_probability': float(result['fraud_probability']),
            'risk_factors': result['risk_factors'],
            'recommendation': result['recommendation']
        })
        
    except Exception as e:
        return jsonify({'error': str(e)}), 500

# Duplicate Salary Detection
@app.route('/api/detect-duplicates', methods=['POST'])
def detect_duplicates():
    """Detect duplicate salary entries"""
    try:
        data = request.json
        
        if not data or 'salaries' not in data:
            return jsonify({'error': 'No salary data provided'}), 400
        
        salaries = data['salaries']
        threshold = data.get('threshold', 0.75)
        
        # Run duplicate detection
        duplicates = duplicate_detector.find_duplicates(salaries, threshold)
        
        return jsonify({
            'success': True,
            'total_records': len(salaries),
            'duplicate_pairs': len(duplicates),
            'duplicates': duplicates
        })
        
    except Exception as e:
        return jsonify({'error': str(e)}), 500

# Transaction Anomaly Detection
@app.route('/api/detect-anomalies', methods=['POST'])
def detect_anomalies():
    """Detect anomalous transactions"""
    try:
        data = request.json
        
        if not data:
            return jsonify({'error': 'No data provided'}), 400
        
        # Extract transaction features
        transaction = {
            'amount': float(data.get('amount', 0)),
            'beneficiary_id': int(data.get('beneficiary_id', 0)),
            'payment_type': data.get('payment_type', 'other'),
            'transaction_date': data.get('transaction_date', ''),
            'historical_avg': float(data.get('historical_avg', 0)),
            'transaction_count': int(data.get('transaction_count', 0))
        }
        
        # Run anomaly detection
        result = anomaly_detector.predict(transaction)
        
        return jsonify({
            'success': True,
            'anomaly_score': float(result['anomaly_score']),
            'risk_level': result['risk_level'],
            'deviation_percentage': float(result['deviation_percentage']),
            'factors': result['factors'],
            'alert_level': result['alert_level']
        })
        
    except Exception as e:
        return jsonify({'error': str(e)}), 500

# Bulk transaction analysis
@app.route('/api/analyze-bulk-transactions', methods=['POST'])
def analyze_bulk_transactions():
    """Analyze multiple transactions at once"""
    try:
        data = request.json
        
        if not data or 'transactions' not in data:
            return jsonify({'error': 'No transactions provided'}), 400
        
        transactions = data['transactions']
        results = []
        
        for txn in transactions:
            transaction = {
                'amount': float(txn.get('amount', 0)),
                'beneficiary_id': int(txn.get('beneficiary_id', 0)),
                'payment_type': txn.get('payment_type', 'other'),
                'transaction_date': txn.get('transaction_date', ''),
                'historical_avg': float(txn.get('historical_avg', 0)),
                'transaction_count': int(txn.get('transaction_count', 0))
            }
            
            result = anomaly_detector.predict(transaction)
            result['transaction_id'] = txn.get('id')
            results.append(result)
        
        # Count by risk level
        risk_summary = {
            'low': sum(1 for r in results if r['risk_level'] == 'low'),
            'medium': sum(1 for r in results if r['risk_level'] == 'medium'),
            'high': sum(1 for r in results if r['risk_level'] == 'high'),
            'critical': sum(1 for r in results if r['risk_level'] == 'critical')
        }
        
        return jsonify({
            'success': True,
            'total_analyzed': len(results),
            'risk_summary': risk_summary,
            'results': results
        })
        
    except Exception as e:
        return jsonify({'error': str(e)}), 500

# Batch beneficiary scanning
@app.route('/api/scan-beneficiaries', methods=['POST'])
def scan_beneficiaries():
    """Scan multiple beneficiaries for fraud"""
    try:
        data = request.json
        
        if not data or 'beneficiaries' not in data:
            return jsonify({'error': 'No beneficiaries provided'}), 400
        
        beneficiaries = data['beneficiaries']
        results = []
        
        for ben in beneficiaries:
            features = {
                'account_number': ben.get('account_number', ''),
                'bvn': ben.get('bvn', ''),
                'phone': ben.get('phone', ''),
                'email': ben.get('email', ''),
                'registration_date': ben.get('registration_date', ''),
                'full_name': ben.get('full_name', ''),
                'bank_name': ben.get('bank_name', '')
            }
            
            result = fraud_detector.predict(features)
            result['beneficiary_id'] = ben.get('id')
            results.append(result)
        
        return jsonify({
            'success': True,
            'total_scanned': len(results),
            'high_risk_count': sum(1 for r in results if r['risk_level'] in ['high', 'critical']),
            'results': results
        })
        
    except Exception as e:
        return jsonify({'error': str(e)}), 500

if __name__ == '__main__':
    print("=" * 60)
    print("AI Fraud Detection ML Service")
    print("=" * 60)
    print("Starting Flask server on http://localhost:5000")
    print("Available endpoints:")
    print("  - GET  /api/model-health")
    print("  - POST /api/detect-fake-beneficiary")
    print("  - POST /api/detect-duplicates")
    print("  - POST /api/detect-anomalies")
    print("  - POST /api/analyze-bulk-transactions")
    print("  - POST /api/scan-beneficiaries")
    print("=" * 60)
    
    app.run(host='0.0.0.0', port=5000, debug=True)
