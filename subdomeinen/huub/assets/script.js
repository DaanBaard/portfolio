(function(){
  // Dag / nacht
  var btn=document.getElementById('daynight');
  function setNight(on){
    document.body.classList.toggle('night',on);
    btn.textContent=on?'☀️ Dag':'🌙 Nacht';
    try{localStorage.setItem('huub-night',on?'1':'0')}catch(e){}
  }
  var saved=null; try{saved=localStorage.getItem('huub-night')}catch(e){}
  setNight(saved==='1');
  btn.addEventListener('click',function(){setNight(!document.body.classList.contains('night'))});

  // De mijn
  var mine=document.getElementById('mine'),msg=document.getElementById('msg');
  var count={gems:0,gold:0,stone:0};
  function cols(){return window.matchMedia('(max-width:560px)').matches?6:8}
  function upd(){for(var k in count)document.getElementById(k).textContent=count[k]}
  function build(){
    mine.innerHTML='';count={gems:0,gold:0,stone:0};upd();msg.textContent='';
    var c=cols(),rows=6;
    for(var r=0;r<rows;r++)for(var i=0;i<c;i++){
      var b=document.createElement('button');b.type='button';b.className='block';
      if(r===0)b.classList.add('grass');else if(r<2)b.classList.add('dirt');
      var roll=Math.random();
      b.dataset.loot=r<2?'none':roll<0.08?'gem':roll<0.22?'gold':'stone';
      b.dataset.hp=r===0?1:r<2?2:3;
      b.setAttribute('aria-label','Blok');
      b.addEventListener('click',hit);
      mine.appendChild(b);
    }
  }
  function hit(e){
    var b=e.currentTarget;if(b.classList.contains('broken'))return;
    var hp=+b.dataset.hp-1;b.dataset.hp=hp;
    if(hp>0){b.classList.remove('hit1','hit2');b.classList.add(hp===1?'hit2':'hit1');return}
    b.className='block broken';b.setAttribute('aria-label','Leeg');
    var l=b.dataset.loot;
    if(l==='gem'){b.classList.add('gem');count.gems++;msg.textContent='Wauw, een diamant!'}
    else if(l==='gold'){b.classList.add('gold');count.gold++;msg.textContent='Goud gevonden!'}
    else if(l==='stone'){count.stone++;msg.textContent=''}
    upd();
    if(!mine.querySelector('.block:not(.broken)'))msg.textContent='De mijn is leeg! Klik op Nieuwe mijn.';
  }
  document.getElementById('reset').addEventListener('click',build);
  build();
})();
