import{a as I}from"./vendor-utils-CpgP2uT4.js";import{S as g}from"./app-DMfdMi4w.js";import{J as W}from"./JsBarcode-BkAkkdZR.js";import{E as K}from"./jspdf.es.min-DHXOnbgX.js";import{r as A,w as J,E as T,G as Y,B as R,D as e,H as X,N as m,F as Z,M as tt}from"./vendor-vue-BO1D6KDi.js";import"./vendor-charts-DlNwwLt1.js";const et={key:0,class:"fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40"},at={class:"bg-white rounded-xl shadow-2xl w-full max-w-3xl p-6 relative max-h-[90vh] overflow-y-auto"},nt={class:"mb-4 grid grid-cols-2 gap-4"},it={class:"font-medium"},dt={class:"font-medium"},ot={class:"font-medium"},st={class:"font-medium"},rt={class:"w-full border text-sm"},lt={class:"border px-2 py-1"},ct={class:"border px-2 py-1"},pt={class:"border px-2 py-1"},ut={class:"border px-2 py-1"},bt={class:"border px-2 py-1"},xt={class:"border px-2 py-1"},gt={class:"border px-2 py-1 text-right"},mt={class:"border px-2 py-1 text-right"},yt={class:"border px-2 py-1"},ft={class:"flex flex-col gap-1"},ht=["onClick"],vt=["onClick"],kt=["disabled","title","onClick"],Dt={__name:"ModalDetailGoodReceive",props:{show:Boolean,gr:Object},emits:["close"],setup(N,{emit:_t}){const F=N,L=A({}),C=A({});function j(i){return i?"Rp "+Number(i).toLocaleString("id-ID"):"-"}const Q=async()=>{var i;if((i=F.gr)!=null&&i.id)try{const{data:o}=await I.get(`/api/food-good-receive/${F.gr.id}/serial-summary`),t={},a={};(o||[]).forEach(s=>{t[s.good_receive_item_id]=Number(s.total||0),a[s.good_receive_item_id]=Number(s.in_use||0)}),L.value=t,C.value=a}catch{L.value={},C.value={}}},G=async i=>{var o,t,a;try{const{data:s}=await I.get(`/api/food-good-receive-items/${i.id}/serial-units`),y=(s==null?void 0:s.units)||[];if(!y.length){await g.fire("Info","Unit konversi item tidak ditemukan.","info");return}const q=y.reduce((r,b)=>(r[b.unit_id]=`${b.unit_name} (qty: ${b.converted_qty})`,r),{}),n=await g.fire({title:`Generate Serial - ${i.item_name}`,html:`Qty diterima: <b>${s.qty_received}</b> ${s.received_unit_name||""}`,input:"select",inputOptions:q,inputPlaceholder:"Pilih unit",showCancelButton:!0,confirmButtonText:"Lanjut",cancelButtonText:"Batal",inputValidator:r=>r?void 0:"Unit wajib dipilih"});if(!n.isConfirmed)return;const c=y.find(r=>Number(r.unit_id)===Number(n.value)),u=Number((c==null?void 0:c.converted_qty)??0),p=(c==null?void 0:c.unit_name)||"";let d=[];try{const{data:r}=await I.get("/api/fgr-serial/units");d=r||[]}catch{}let w=d.map(r=>`<option value="${r.id}">${r.name}</option>`).join("");const{value:f,isConfirmed:S}=await g.fire({title:"Konversi Unit (Opsional)",html:`
        <div style="text-align:left;font-size:14px;">
          <div style="margin-bottom:10px;">
            <strong>Unit terpilih:</strong> ${p}<br>
            <strong>Qty hasil konversi:</strong> ${u}
          </div>
          <div style="margin-bottom:10px;">
            <label style="font-weight:600;display:block;margin-bottom:4px;">Mode:</label>
            <div style="display:flex;gap:16px;">
              <label style="cursor:pointer;"><input type="radio" name="swal-conv-mode" value="no" checked> Tanpa Konversi</label>
              <label style="cursor:pointer;"><input type="radio" name="swal-conv-mode" value="yes"> Konversi Unit</label>
            </div>
          </div>
          <div id="swal-conv-wrapper" style="display:none;margin-bottom:10px;">
            <div style="margin-bottom:8px;">
              <label style="font-weight:600;display:block;margin-bottom:4px;">Unit Tujuan Serial:</label>
              <select id="swal-repack-unit" class="swal2-select" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;">
                <option value="">-- Pilih Unit --</option>
                ${w}
              </select>
            </div>
            <div>
              <label style="font-weight:600;display:block;margin-bottom:4px;">1 <span id="swal-target-unit-label">[unit tujuan]</span> = berapa ${p}?</label>
              <input type="number" id="swal-repack-qty" min="0.01" step="0.01" value="1" class="swal2-input" style="width:100%;margin:0;">
            </div>
          </div>
          <div style="margin-top:12px;padding:8px;background:#f3f4f6;border-radius:6px;">
            <span style="font-weight:600;">Jumlah serial:</span> <span id="swal-serial-count">${u}</span>
          </div>
          <div style="margin-top:12px;">
            <label style="font-weight:600;display:block;margin-bottom:4px;">Exp Date (Opsional):</label>
            <input type="date" id="swal-exp-date" class="swal2-input" style="width:100%;margin:0;">
          </div>
        </div>
      `,icon:"question",showCancelButton:!0,confirmButtonText:"Ya, generate",cancelButtonText:"Batal",didOpen:()=>{const r=document.querySelectorAll('input[name="swal-conv-mode"]'),b=document.getElementById("swal-conv-wrapper"),v=document.getElementById("swal-repack-unit"),h=document.getElementById("swal-repack-qty"),_=document.getElementById("swal-serial-count"),$=document.getElementById("swal-target-unit-label"),l=()=>{var B;if((((B=document.querySelector('input[name="swal-conv-mode"]:checked'))==null?void 0:B.value)||"no")==="yes"){const D=Math.max(.01,parseFloat(h.value)||1);_.textContent=Math.ceil(u/D)}else _.textContent=u};r.forEach(x=>x.addEventListener("change",B=>{b.style.display=B.target.value==="yes"?"block":"none",l()})),v.addEventListener("change",()=>{const x=v.options[v.selectedIndex];$.textContent=(x==null?void 0:x.text)||"[unit tujuan]"}),h.addEventListener("input",l)},preConfirm:()=>{var v,h,_,$;const r=((v=document.querySelector('input[name="swal-conv-mode"]:checked'))==null?void 0:v.value)||"no",b=((h=document.getElementById("swal-exp-date"))==null?void 0:h.value)||null;if(r==="yes"){const l=(_=document.getElementById("swal-repack-unit"))==null?void 0:_.value,x=parseFloat(($=document.getElementById("swal-repack-qty"))==null?void 0:$.value)||0;return l?x<=0?(g.showValidationMessage("Qty konversi harus lebih dari 0"),!1):{repack_unit_id:parseInt(l),repack_qty:x,exp_date:b}:(g.showValidationMessage("Pilih unit tujuan terlebih dahulu"),!1)}return{repack_unit_id:null,repack_qty:null,exp_date:b}}});if(!S||!f)return;const E=await I.post(`/api/food-good-receive-items/${i.id}/generate-serials`,{unit_id:Number(n.value),repack_unit_id:f.repack_unit_id,repack_qty:f.repack_qty,exp_date:f.exp_date||null});await g.fire("Berhasil",((o=E.data)==null?void 0:o.message)||"Serial berhasil dibuat.","success"),await Q()}catch(s){const y=((a=(t=s==null?void 0:s.response)==null?void 0:t.data)==null?void 0:a.message)||"Gagal generate serial.";await g.fire("Error",y,"error")}},H=async i=>{var o,t;try{const{data:a}=await I.get(`/api/food-good-receive-items/${i.id}/serials`);if(!a||!a.length){await g.fire("Info","Belum ada serial untuk item ini.","info");return}const s=n=>n!=null?parseFloat(Number(n).toFixed(4)).toString():"",y=n=>{if(!n)return"-";const c=new Date(n);return Number.isNaN(c.getTime())?n:c.toLocaleDateString("id-ID")},q=a.slice(0,200).map((n,c)=>{const u=n.repack_unit_id&&n.repack_qty?`<span style="background:#f3e8ff;color:#7c3aed;padding:1px 6px;border-radius:4px;font-size:10px;font-weight:600;">1 ${n.repack_unit_name||"?"} = ${s(n.repack_qty)} ${n.unit_name||""}</span>`:'<span style="background:#e0f2fe;color:#0369a1;padding:1px 6px;border-radius:4px;font-size:10px;">Tanpa konversi</span>';return`<tr>
            <td style="border:1px solid #ddd;padding:4px;text-align:center;">${c+1}</td>
            <td style="border:1px solid #ddd;padding:4px;">${n.serial_number}</td>
            <td style="border:1px solid #ddd;padding:4px;">${n.unit_name||"-"}</td>
            <td style="border:1px solid #ddd;padding:4px;">${n.specification||"-"}</td>
            <td style="border:1px solid #ddd;padding:4px;">${n.brand||"-"}</td>
            <td style="border:1px solid #ddd;padding:4px;">${u}</td>
            <td style="border:1px solid #ddd;padding:4px;">${y(n.exp_date)}</td>
            <td style="border:1px solid #ddd;padding:4px;">${n.pr_number||"-"}</td>
            <td style="border:1px solid #ddd;padding:4px;">${n.po_number||"-"}</td>
            <td style="border:1px solid #ddd;padding:4px;">${n.gr_number||"-"}</td>
            <td style="border:1px solid #ddd;padding:4px;text-align:center;">
              <button
                type="button"
                class="serial-pdf-btn"
                data-serial="${n.serial_number}"
                data-repack-unit-name="${n.repack_unit_name||""}"
                data-repack-qty="${n.repack_qty||""}"
                data-unit-name="${n.unit_name||""}"
                data-exp-date="${n.exp_date||""}"
                style="padding:2px 8px;background:#dbeafe;color:#1d4ed8;border-radius:4px;border:0;cursor:pointer;"
              >
                PDF 10x5
              </button>
            </td>
          </tr>`}).join("");await g.fire({title:`Serial - ${i.item_name}`,width:980,html:`
        <div style="display:flex;justify-content:flex-end;margin-bottom:8px;">
          <button
            id="download-all-serial-pdf-btn"
            type="button"
            style="padding:6px 10px;background:#dbeafe;color:#1d4ed8;border-radius:6px;border:0;cursor:pointer;font-size:12px;font-weight:600;"
          >
            Download All PDF (10x5cm)
          </button>
        </div>
        <div style="max-height:420px;overflow:auto;">
          <table style="width:100%;border-collapse:collapse;font-size:12px;">
            <thead>
              <tr>
                <th style="border:1px solid #ddd;padding:4px;">No</th>
                <th style="border:1px solid #ddd;padding:4px;">Serial</th>
                <th style="border:1px solid #ddd;padding:4px;">Unit</th>
                <th style="border:1px solid #ddd;padding:4px;">Spesifikasi</th>
                <th style="border:1px solid #ddd;padding:4px;">Merk</th>
                <th style="border:1px solid #ddd;padding:4px;">Konversi</th>
                <th style="border:1px solid #ddd;padding:4px;">Exp Date</th>
                <th style="border:1px solid #ddd;padding:4px;">No PR</th>
                <th style="border:1px solid #ddd;padding:4px;">No PO</th>
                <th style="border:1px solid #ddd;padding:4px;">No GR</th>
                <th style="border:1px solid #ddd;padding:4px;">Print</th>
              </tr>
            </thead>
            <tbody>${q}</tbody>
          </table>
        </div>
      `,didOpen:()=>{const n=document.getElementById("download-all-serial-pdf-btn");n&&n.addEventListener("click",()=>{var u,p,d,w,f,S;z(a.map(E=>E.serial_number),i.item_name,{repackUnitName:((u=a[0])==null?void 0:u.repack_unit_name)||null,repackQty:((p=a[0])==null?void 0:p.repack_qty)||null,unitName:((d=a[0])==null?void 0:d.unit_name)||"",expDate:((w=a[0])==null?void 0:w.exp_date)||null,specification:((f=a[0])==null?void 0:f.specification)||i.specification||null,brand:((S=a[0])==null?void 0:S.brand)||i.brand||null})}),document.querySelectorAll(".serial-pdf-btn").forEach(u=>{u.addEventListener("click",p=>{var r,b,v,h,_,$,l;const d=(r=p.target)==null?void 0:r.getAttribute("data-serial"),w=((b=p.target)==null?void 0:b.getAttribute("data-repack-unit-name"))||null,f=((v=p.target)==null?void 0:v.getAttribute("data-repack-qty"))||null,S=((h=p.target)==null?void 0:h.getAttribute("data-unit-name"))||"",E=((_=p.target)==null?void 0:_.getAttribute("data-exp-date"))||null;d&&z([d],i.item_name,{repackUnitName:w||null,repackQty:f?parseFloat(f):null,unitName:S,expDate:E||null,specification:(($=a[0])==null?void 0:$.specification)||i.specification||null,brand:((l=a[0])==null?void 0:l.brand)||i.brand||null})})})}})}catch(a){const s=((t=(o=a==null?void 0:a.response)==null?void 0:o.data)==null?void 0:t.message)||"Gagal mengambil serial.";await g.fire("Error",s,"error")}},z=(i,o,t={})=>{if(!(i!=null&&i.length))return;const a=100,s=50,y=5,q=5,n=5,c=3,u=297,p=210,d=new K({orientation:"landscape",unit:"mm",format:[u,p]}),w=s+y,f=p-n*2,S=Math.max(1,Math.floor(f/w));i.forEach((r,b)=>{const v=c*S,h=b%v;b>0&&h===0&&d.addPage([u,p],"landscape");const _=Math.floor(h/c),$=h%c,l=q+$*(a+y),x=n+_*w;d.setDrawColor(0,0,0),d.setLineWidth(.5),d.rect(l,x,a,s);const B=a-10,D=20,P=3,U=document.createElement("canvas");U.width=B*P,U.height=D*P,W(U,r,{width:1.5*P,height:D*P,displayValue:!1});const V=l+(a-B)/2;d.addImage(U,"PNG",V,x+3,B,D);let k=x+D+5;if(d.setFontSize(8),d.setFont(void 0,"bold"),d.text(`SERIAL: ${r}`,l+a/2,k,{align:"center"}),k+=4.5,d.setFontSize(9),d.setFont(void 0,"bold"),d.text(`${o||""}`,l+a/2,k,{align:"center"}),k+=3.5,t!=null&&t.brand&&(d.setFontSize(7),d.setFont(void 0,"normal"),d.text(`Merk: ${String(t.brand).slice(0,45)}`,l+a/2,k,{align:"center"}),k+=3.5),t!=null&&t.specification&&(d.setFontSize(7),d.setFont(void 0,"normal"),d.text(`Spesifikasi: ${String(t.specification).slice(0,40)}`,l+a/2,k,{align:"center"}),k+=3.5),t!=null&&t.repackUnitName&&(t!=null&&t.repackQty)){const M=parseFloat(Number(t.repackQty).toFixed(4)).toString();d.setFontSize(7),d.setFont(void 0,"bold"),d.text(`1 ${t.repackUnitName.toUpperCase()} = ${M} ${(t.unitName||"").toUpperCase()}`,l+a/2,k,{align:"center"}),k+=3.5}if(t!=null&&t.expDate){const M=new Date(t.expDate).toLocaleDateString("id-ID");d.setFontSize(7),d.setFont(void 0,"bold"),d.text(`EXP: ${M}`,l+a/2,k,{align:"center"})}});const E=i[0]||"serial";d.save(`${E}_labels_10x5cm.pdf`)},O=async i=>{var t,a;if((await g.fire({title:"Rollback serial?",text:"Semua serial untuk item ini akan dihapus (di GR ini).",icon:"warning",showCancelButton:!0,confirmButtonText:"Ya, rollback",cancelButtonText:"Batal",confirmButtonColor:"#d33"})).isConfirmed)try{const{data:s}=await I.delete(`/api/food-good-receive-items/${i.id}/serials`);await g.fire("Berhasil",(s==null?void 0:s.message)||"Rollback serial berhasil.","success"),await Q()}catch(s){const y=((a=(t=s==null?void 0:s.response)==null?void 0:t.data)==null?void 0:a.message)||"Gagal rollback serial.";await g.fire("Error",y,"error")}};return J(()=>{var i;return[F.show,(i=F.gr)==null?void 0:i.id]},([i])=>{i&&Q()},{immediate:!0}),(i,o)=>N.show?(R(),T("div",et,[e("div",at,[o[8]||(o[8]=e("h2",{class:"text-xl font-bold mb-4 flex items-center gap-2"},[e("i",{class:"fa-solid fa-file-lines text-blue-500"}),X(" Detail Good Receive ")],-1)),e("button",{onClick:o[0]||(o[0]=t=>i.$emit("close")),class:"absolute top-4 right-4 text-gray-400 hover:text-red-500"},o[1]||(o[1]=[e("i",{class:"fa-solid fa-xmark text-2xl"},null,-1)])),e("div",nt,[e("div",null,[o[2]||(o[2]=e("div",{class:"text-sm text-gray-500"},"Tanggal",-1)),e("div",it,m(N.gr.receive_date),1)]),e("div",null,[o[3]||(o[3]=e("div",{class:"text-sm text-gray-500"},"No. PO",-1)),e("div",dt,m(N.gr.po_number),1)]),e("div",null,[o[4]||(o[4]=e("div",{class:"text-sm text-gray-500"},"Supplier",-1)),e("div",ot,m(N.gr.supplier_name),1)]),e("div",null,[o[5]||(o[5]=e("div",{class:"text-sm text-gray-500"},"Petugas",-1)),e("div",st,m(N.gr.received_by_name),1)])]),e("div",null,[o[7]||(o[7]=e("div",{class:"font-semibold mb-2"},"Daftar Item",-1)),e("table",rt,[o[6]||(o[6]=e("thead",{class:"bg-gray-100"},[e("tr",null,[e("th",{class:"border px-2 py-1"},"Nama Item"),e("th",{class:"border px-2 py-1"},"Qty Diterima"),e("th",{class:"border px-2 py-1"},"Qty Ditolak"),e("th",{class:"border px-2 py-1"},"Unit"),e("th",{class:"border px-2 py-1"},"Spesifikasi"),e("th",{class:"border px-2 py-1"},"Merk"),e("th",{class:"border px-2 py-1"},"Harga"),e("th",{class:"border px-2 py-1"},"Total"),e("th",{class:"border px-2 py-1"},"Serial")])],-1)),e("tbody",null,[(R(!0),T(Z,null,tt(N.gr.items||[],t=>(R(),T("tr",{key:t.id},[e("td",lt,m(t.item_name),1),e("td",ct,m(t.qty_received),1),e("td",pt,m(t.qty_rejected??"—"),1),e("td",ut,m(t.unit_name),1),e("td",bt,m(t.specification||"-"),1),e("td",xt,m(t.brand||"-"),1),e("td",gt,m(j(t.price)),1),e("td",mt,m(j(t.qty_received*t.price)),1),e("td",yt,[e("div",ft,[e("button",{type:"button",class:"px-2 py-1 text-xs rounded bg-blue-100 text-blue-700 hover:bg-blue-200",onClick:a=>G(t)}," Generate Serial ",8,ht),e("button",{type:"button",class:"px-2 py-1 text-xs rounded bg-gray-100 text-gray-700 hover:bg-gray-200",onClick:a=>H(t)}," Lihat Serial ("+m(L.value[t.id]||0)+") ",9,vt),e("button",{type:"button",class:"px-2 py-1 text-xs rounded bg-red-100 text-red-700 hover:bg-red-200 disabled:opacity-50 disabled:cursor-not-allowed",disabled:(C.value[t.id]||0)>0,title:(C.value[t.id]||0)>0?"Ada serial yang sudah digunakan — tidak bisa rollback.":"",onClick:a=>O(t)}," Rollback Serial ",8,kt)])])]))),128))])])])])])):Y("",!0)}};export{Dt as default};
