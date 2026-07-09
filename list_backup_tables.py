import re

sql_path = r"_LIXEIRA_20260218_175817\db.sql"
with open(sql_path, "r", encoding="utf-8", errors="ignore") as f:
    content = f.read()

# Find all CREATE TABLE statements
matches = re.findall(r"CREATE TABLE `?([a-zA-Z_0-9]+)`?", content, re.IGNORECASE)
print("Tables in backup:")
for table in sorted(list(set(matches))):
    print(f"  {table}")
