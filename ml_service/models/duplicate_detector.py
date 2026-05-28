"""
Duplicate Detector - Duplicate Salary Detection
Uses fuzzy matching and similarity scoring to detect duplicate salary entries
"""
import numpy as np
from datetime import datetime
import re
from difflib import SequenceMatcher

class DuplicateDetector:
    def __init__(self):
        self.model = None
        self.model_path = None
        print("Duplicate detector initialized")
    
    def is_loaded(self):
        """Check if detector is ready"""
        return True
    
    def normalize_string(self, s):
        """Normalize string for comparison"""
        if not s:
            return ''
        s = s.lower().strip()
        s = re.sub(r'[^a-z0-9\s]', '', s)
        s = re.sub(r'\s+', ' ', s)
        return s
    
    def calculate_name_similarity(self, name1, name2):
        """Calculate similarity between two names"""
        name1_norm = self.normalize_string(name1)
        name2_norm = self.normalize_string(name2)
        
        if not name1_norm or not name2_norm:
            return 0.0
        
        # Direct sequence matching
        seq_similarity = SequenceMatcher(None, name1_norm, name2_norm).ratio()
        
        # Word-level matching
        words1 = set(name1_norm.split())
        words2 = set(name2_norm.split())
        
        if len(words1) == 0 or len(words2) == 0:
            return 0.0
        
        # Jaccard similarity
        intersection = words1.intersection(words2)
        union = words1.union(words2)
        jaccard_similarity = len(intersection) / len(union)
        
        # Combined score
        return (seq_similarity * 0.6) + (jaccard_similarity * 0.4)
    
    def calculate_similarity_score(self, salary1, salary2):
        """Calculate overall similarity between two salary records"""
        scores = {}
        
        # Name similarity (weight: 0.30)
        name_sim = self.calculate_name_similarity(
            salary1.get('employee_name', ''),
            salary2.get('employee_name', '')
        )
        scores['name_similarity'] = name_sim
        
        # Account number match (weight: 0.35)
        account1 = self.normalize_string(salary1.get('account_number', ''))
        account2 = self.normalize_string(salary2.get('account_number', ''))
        account_match = 1.0 if account1 == account2 and account1 else 0.0
        scores['account_match'] = account_match
        
        # Employee ID match (weight: 0.20)
        emp_id1 = self.normalize_string(salary1.get('employee_id', ''))
        emp_id2 = self.normalize_string(salary2.get('employee_id', ''))
        emp_id_match = 1.0 if emp_id1 == emp_id2 and emp_id1 else 0.0
        scores['employee_id_match'] = emp_id_match
        
        # Amount similarity (weight: 0.10)
        amount1 = float(salary1.get('salary_amount', 0))
        amount2 = float(salary2.get('salary_amount', 0))
        if amount1 > 0 and amount2 > 0:
            amount_diff = abs(amount1 - amount2) / max(amount1, amount2)
            amount_sim = max(0, 1.0 - amount_diff)
        else:
            amount_sim = 0.0
        scores['amount_similarity'] = amount_sim
        
        # Department match (weight: 0.05)
        dept1 = self.normalize_string(salary1.get('department', ''))
        dept2 = self.normalize_string(salary2.get('department', ''))
        dept_match = 1.0 if dept1 == dept2 and dept1 else 0.0
        scores['department_match'] = dept_match
        
        # Weighted overall score
        overall_score = (
            scores['name_similarity'] * 0.30 +
            scores['account_match'] * 0.35 +
            scores['employee_id_match'] * 0.20 +
            scores['amount_similarity'] * 0.10 +
            scores['department_match'] * 0.05
        )
        
        return overall_score, scores
    
    def find_duplicates(self, salaries, threshold=0.75):
        """Find duplicate salary entries"""
        duplicates = []
        n = len(salaries)
        
        print(f"Checking {n} salary records for duplicates...")
        
        # Compare all pairs
        for i in range(n):
            for j in range(i + 1, n):
                similarity_score, component_scores = self.calculate_similarity_score(
                    salaries[i], salaries[j]
                )
                
                if similarity_score >= threshold:
                    duplicate_pair = {
                        'record_1': {
                            'index': i,
                            'employee_id': salaries[i].get('employee_id'),
                            'employee_name': salaries[i].get('employee_name'),
                            'account_number': salaries[i].get('account_number'),
                            'salary_amount': float(salaries[i].get('salary_amount', 0)),
                            'department': salaries[i].get('department')
                        },
                        'record_2': {
                            'index': j,
                            'employee_id': salaries[j].get('employee_id'),
                            'employee_name': salaries[j].get('employee_name'),
                            'account_number': salaries[j].get('account_number'),
                            'salary_amount': float(salaries[j].get('salary_amount', 0)),
                            'department': salaries[j].get('department')
                        },
                        'similarity_score': round(similarity_score, 4),
                        'component_scores': {k: round(v, 4) for k, v in component_scores.items()},
                        'matched_fields': self.get_matched_fields(component_scores),
                        'confidence': self.get_confidence_level(similarity_score)
                    }
                    duplicates.append(duplicate_pair)
        
        print(f"Found {len(duplicates)} potential duplicate pairs")
        
        # Sort by similarity score (highest first)
        duplicates.sort(key=lambda x: x['similarity_score'], reverse=True)
        
        return duplicates
    
    def get_matched_fields(self, component_scores):
        """Get list of matched fields"""
        matched = []
        
        if component_scores.get('name_similarity', 0) > 0.7:
            matched.append('Employee Name')
        
        if component_scores.get('account_match', 0) > 0.9:
            matched.append('Account Number')
        
        if component_scores.get('employee_id_match', 0) > 0.9:
            matched.append('Employee ID')
        
        if component_scores.get('amount_similarity', 0) > 0.9:
            matched.append('Salary Amount')
        
        if component_scores.get('department_match', 0) > 0.9:
            matched.append('Department')
        
        return matched
    
    def get_confidence_level(self, score):
        """Get confidence level based on score"""
        if score >= 0.95:
            return 'very_high'
        elif score >= 0.85:
            return 'high'
        elif score >= 0.75:
            return 'medium'
        else:
            return 'low'
    
    def load_or_train_model(self):
        """Load or initialize the model"""
        # This detector uses rule-based approach, no training needed
        pass
    
    def train_model(self):
        """Train the model (not needed for rule-based approach)"""
        print("Duplicate detector uses rule-based approach, no training required")
