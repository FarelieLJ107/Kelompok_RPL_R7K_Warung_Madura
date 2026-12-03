import re, requests
import os
B=os.environ.get("KASIR_BASE", "http://127.0.0.1:8080/")
def csrf(h): return re.search(r'name="csrf" value="([0-9a-f]+)"', h).group(1)
def masuk(u,p):
    s=requests.Session(); s.post(B+"login.php",data={"csrf":csrf(s.get(B+"login.php").text),"username":u,"password":p}); return s
def jual(s,items,bayar):
    d=[("csrf",csrf(s.get(B+"kasir.php").text)),("uang_dibayar",str(bayar))]
    for i,j in items: d+=[("item_id[]",str(i)),("item_jumlah[]",str(j))]
    assert "struk.php" in s.post(B+"kasir.php",data=d).url
siti=masuk("siti","pegawai123"); pem=masuk("pemilik","pemilik123"); rz=masuk("rizky","pegawai123")
jual(siti,[(1,1),(4,1)],100000); jual(pem,[(3,5),(5,1)],50000); jual(rz,[(7,5),(10,1)],20000); jual(siti,[(6,3),(9,1)],20000)
print("seed ok")
