import os
import shutil

# Configurações - AJUSTAR AQUI O NOME DA PASTA GERADA NO PASSO ANTERIOR
TRASH_DIR = "_LIXEIRA_20260218_175817" 

# Arquivos para restaurar (Falsos positivos)
RESTORE_LIST = [
    "api_backup.php",
    "cron_backup.php",
    "api_users_backup.php"
]

def main():
    base_dir = os.getcwd()
    trash_path = os.path.join(base_dir, TRASH_DIR)
    
    if not os.path.exists(trash_path):
        print(f"Pasta da lixeira não encontrada: {TRASH_DIR}")
        return

    print(f"Restaurando arquivos críticos de: {TRASH_DIR}")
    
    for filename in RESTORE_LIST:
        src = os.path.join(trash_path, filename)
        dst = os.path.join(base_dir, filename)
        
        if os.path.exists(src):
            try:
                shutil.move(src, dst)
                print(f"[RESTAURADO] {filename}")
            except Exception as e:
                print(f"[ERRO] Falha ao restaurar {filename}: {e}")
        else:
            print(f"[AVISO] Arquivo não encontrado na lixeira: {filename}")

    print("Restauração concluída.")

if __name__ == "__main__":
    main()
