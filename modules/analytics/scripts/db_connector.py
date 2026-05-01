import pymysql
import configparser
import os

def get_db_connection():
    config = configparser.ConfigParser()
    config_path = os.path.join(os.path.dirname(__file__), 'analytics_config.ini')
    config.read(config_path)
    
    return pymysql.connect(
        host=config['database']['host'],
        port=int(config['database']['port']),
        user=config['database']['user'],
        password=config['database']['password'],
        db=config['database']['dbname']
    )
