import pymysql

host = '199.193.116.34'
db = 'pixeldes_painel_oficial'
user = 'pixeldes_painel'
pwd = 'Pixel@8206271'

conn = pymysql.connect(host=host, user=user, password=pwd, database=db, charset='utf8mb4', connect_timeout=15)
cur = conn.cursor()

hash_val = '8c6fb1d87b1eebee74b028f26b1904d1'

print('=== Buscando proposta perdida ===')
print()

# Listar todas as tabelas
cur.execute('SHOW TABLES')
all_tables = [t[0] for t in cur.fetchall()]
print('Todas as tabelas:', all_tables)
print()

# Verificar tabelas relacionadas a propostas/documentos
for t in all_tables:
    if any(x in t.lower() for x in ['propos', 'quot', 'document', 'contract']):
        cur.execute(f'SELECT COUNT(*) FROM `{t}`')
        count = cur.fetchone()[0]
        print(f'Tabela {t}: {count} registros')
        if count > 0:
            cur.execute(f'SELECT * FROM `{t}` LIMIT 2')
            rows = cur.fetchall()
            cols = [c[0] for c in cur.description]
            print(f'  Colunas: {cols}')
            for row in rows:
                print(f'  Row: {str(row)[:200]}')
        print()

# Buscar o hash em todas as tabelas
print('=== Buscando hash em todas as tabelas ===')
for t in all_tables:
    try:
        cur.execute(f'SHOW COLUMNS FROM `{t}`')
        cols = cur.fetchall()
        text_cols = [c[0] for c in cols if any(tp in c[1].lower() for tp in ['varchar', 'text', 'char'])]
        for col in text_cols:
            cur.execute(f'SELECT COUNT(*) FROM `{t}` WHERE `{col}` LIKE %s', (f'%{hash_val}%',))
            cnt = cur.fetchone()[0]
            if cnt > 0:
                print(f'HASH ENCONTRADO em {t}.{col}!')
                cur.execute(f'SELECT * FROM `{t}` WHERE `{col}` LIKE %s', (f'%{hash_val}%',))
                for row in cur.fetchall():
                    print(f'  {str(row)[:500]}')
    except Exception as e:
        pass

conn.close()
print()
print('Busca concluida!')
