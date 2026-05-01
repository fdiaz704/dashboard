import pandas as pd
from db_connector import get_db_connection
conn = get_db_connection()
df = pd.read_sql("SELECT Fecha FROM DATALOG LIMIT 5", conn)
print(df.head())
print(df['Fecha'].tolist())
conn.close()
