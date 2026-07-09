import re

sql_path = r"_LIXEIRA_20260218_175817\db.sql"
with open(sql_path, "r", encoding="utf-8", errors="ignore") as f:
    content = f.read()

print("Searching for app_settings inserts in db.sql:")
inserts = re.findall(r"INSERT INTO `?app_settings`?.*?\);", content, re.DOTALL | re.IGNORECASE)
for ins in inserts:
    print(ins)
