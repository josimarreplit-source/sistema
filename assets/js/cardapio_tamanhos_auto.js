
async function carregarTamanhosPizza(){
 const c=document.querySelector(".size-options");
 const b=document.getElementById("btn-next-sabores");
 c.innerHTML="Carregando...";
 b.disabled=true;
 try{
  const r=await fetch("/config/cardapio_data.php");
  const d=await r.json();
  const t=d.tamanhos||[];
  if(!t.length){c.innerHTML="Nenhum tamanho.";return;}
  c.innerHTML="";
  t.forEach(x=>{
    const it=document.createElement("div");
    it.classList.add("size-option");
    it.innerHTML=`<div>${x.nome}</div><div>${x.fatias||""} fatias</div>`;
    it.onclick=()=>{document.querySelectorAll(".size-option").forEach(z=>z.classList.remove("selected"));it.classList.add("selected");b.disabled=false;window.TAMANHO_ESCOLHIDO=x;};
    c.appendChild(it);
  });
 }catch(e){c.innerHTML="Erro ao carregar.";console.error(e);}
}
document.addEventListener("DOMContentLoaded",carregarTamanhosPizza);
