import sys
import json
import argparse
import pandas as pd
from datetime import datetime
from db_connector import get_db_connection

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--mode', required=True, help='resumen, rendimiento, comportamiento o detalle')
    parser.add_argument('--date_from', required=True)
    parser.add_argument('--date_to', required=True)
    parser.add_argument('--parking_id', type=int, default=None)
    args = parser.parse_args()
    
    conn = get_db_connection()
    try:
        if args.mode == 'comportamiento':
            result = run_comportamiento(conn, args.date_from, args.date_to, args.parking_id)
        else:
            result = {"error": f"Mode {args.mode} not implemented yet in Python."}
            
        print(json.dumps(result))
    except Exception as e:
        print(json.dumps({"error": str(e)}))
    finally:
        conn.close()

def run_comportamiento(conn, date_from, date_to, parking_id):
    dt_from = f"{date_from} 00:00:00"
    dt_to = f"{date_to} 23:59:59"
    
    # Extraer datos raw
    query = """
        SELECT Fecha, Accion, Usuario_app, id_locker, id_space 
        FROM DATALOG 
        WHERE Accion IN ('Registro con apertura', 'Apertura simple', 'Reserva de plaza')
        AND Fecha BETWEEN %s AND %s
        AND id_space != '0' AND id_locker != '0'
        AND Usuario_app != 'AdminR3recymed'
    """
    params = [dt_from, dt_to]
    
    if parking_id:
        query += " AND id_locker = %s"
        params.append(parking_id)
        
    import warnings
    warnings.filterwarnings('ignore')
    df = pd.read_sql(query, conn, params=params)
    
    if df.empty:
        return {"error": "No hay datos para este periodo"}
        
    df['Fecha'] = pd.to_datetime(df['Fecha'], errors='coerce')
    df = df.dropna(subset=['Fecha'])
    
    # KPIs
    usuarios_unicos = int(df['Usuario_app'].nunique())
    usos = int(len(df[df['Accion'].isin(['Registro con apertura', 'Apertura simple'])]))
    u_apertura = int(df[df['Accion'] == 'Registro con apertura']['Usuario_app'].nunique())
    
    u_con_reserva = int(df[df['Accion'] == 'Reserva de plaza']['Usuario_app'].nunique())
    u_recurrentes = int(df[df['Accion'] == 'Apertura simple']['Usuario_app'].nunique())
    
    frecuencia = round(usos / usuarios_unicos, 2) if usuarios_unicos > 0 else 0
    tasa_exito = round(u_apertura / usuarios_unicos * 100, 1) if usuarios_unicos > 0 else 0
    
    # Calcular duraciones de estancia: ordenar por locker, space, fecha
    df_aperturas = df[df['Accion'] == 'Registro con apertura'].copy()
    df_aperturas.sort_values(by=['id_locker', 'id_space', 'Fecha'], inplace=True)
    
    # La siguiente apertura en la misma plaza marca el fin de la sesión
    df_aperturas['Next_Fecha'] = df_aperturas.groupby(['id_locker', 'id_space'])['Fecha'].shift(-1)
    
    # Filtrar sesiones cerradas (tienen Next_Fecha)
    df_closed = df_aperturas.dropna(subset=['Next_Fecha']).copy()
    df_closed['Duration_H'] = (df_closed['Next_Fecha'] - df_closed['Fecha']).dt.total_seconds() / 3600
    
    estancia_media = round(df_closed['Duration_H'].mean(), 1) if not df_closed.empty else 0
    total_sesiones = len(df_closed)
    
    # Tramos
    def get_tramo(h):
        if h < 2: return '<2h'
        if h < 8: return '2-8h'
        if h < 24: return '8-24h'
        if h < 168: return '1-7d'
        return '>7d'
        
    if not df_closed.empty:
        df_closed['Tramo'] = df_closed['Duration_H'].apply(get_tramo)
        tramos_count = df_closed['Tramo'].value_counts().to_dict()
    else:
        tramos_count = {}
        
    largas_24h = tramos_count.get('1-7d', 0) + tramos_count.get('>7d', 0)
    pct_largas = round(largas_24h / total_sesiones * 100, 1) if total_sesiones > 0 else 0
    
    return {
        "kpis": {
            "usuarios_unicos": usuarios_unicos,
            "frecuencia_media": frecuencia,
            "estancia_media_h": estancia_media,
            "pct_largas_24h": pct_largas,
            "tasa_exito_pct": tasa_exito,
            "total_sesiones": total_sesiones,
            "u_apertura": u_apertura,
            "u_con_reserva": u_con_reserva,
            "u_recurrentes": u_recurrentes
        },
        "tramos_count": tramos_count,
        "python_engine": True
    }

if __name__ == '__main__':
    main()
