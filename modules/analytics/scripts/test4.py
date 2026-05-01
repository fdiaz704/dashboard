import pandas as pd
from db_connector import get_db_connection
import warnings
warnings.filterwarnings('ignore')
conn = get_db_connection()
df = pd.read_sql("SELECT Fecha, Accion, Usuario_app, id_locker, id_space FROM DATALOG WHERE Fecha NOT LIKE '%Fecha%' ORDER BY Fecha DESC LIMIT 5", conn)
print(df.to_string())
conn.close()
