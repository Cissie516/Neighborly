document.addEventListener("DOMContentLoaded",()=>{
    enableSuburbDropdown();
    filterOptions("suburb-search","suburb-options");
    filterOptions("interest-search","interest-options");
    enableInterestCreation();
    enableSortDropdown();
    bindPostClickActions();
    enablePostEditing();
    enablePostDeletion();
    enableEditSuburbDropdown();
    enableReplySubmission();
    const w=document.querySelector(".main-content[data-post-id]");
    if(w) fetchReplies(w.dataset.postId);
    enablePostFormReveal();
    const pollBtn = document.getElementById('poll-button');
    const wrapper = document.querySelector('.content-wrapper');
    if (pollBtn && wrapper) {
      pollBtn.addEventListener('click', () => {
        const open = wrapper.classList.toggle('poll-open');
        pollBtn.textContent = open ? 'Hide Poll' : 'Show Poll';
      });
    }
    enablePollAJAX();
    enableOptionAddition();
    enableQuestionFormToggle();
    const filterBtn = document.getElementById("discussion-filter-toggle");
    const filterBar = document.querySelector(".card-content form#sort-form")?.parentElement?.parentElement;
  
    if (filterBtn && filterBar) {
      filterBtn.addEventListener("click", () => {
        filterBar.style.display = (filterBar.style.display === "none") ? "block" : "none";
      });
    }
    enableDynamicInterestBox();
  });
  
  function enableSuburbDropdown(){
    const i=document.getElementById("suburb-post-search"),
          l=document.getElementById("suburb-post-options"),
          h=document.getElementById("suburb-post-hidden");
    if(!i||!l||!h) return;
    i.onfocus=()=>l.style.display="block";
    i.oninput=()=>{
      const t=i.value.toLowerCase();
      l.querySelectorAll(".dropdown-item").forEach(it=>{
        it.style.display=it.textContent.toLowerCase().includes(t)?"block":"none";
      });
    };
    l.onclick=e=>{
      if(e.target.classList.contains("dropdown-item")){
        i.value=e.target.textContent;
        h.value=e.target.dataset.value;
        l.style.display="none";
      }
    };
    document.addEventListener("click",e=>{
      if(!i.contains(e.target)&&!l.contains(e.target)) l.style.display="none";
    });
  }
  
  function filterOptions(inputId, boxId, queryParam) {
      const input = document.getElementById(inputId);
      const box = document.getElementById(boxId);
      const labels = Array.from(box.querySelectorAll("label"));
      const originalOrder = labels.map(label => label.cloneNode(true));

      const urlParams = new URLSearchParams(window.location.search);
      let existingValue = urlParams.get(queryParam);
      if (!existingValue && queryParam === "suburb") {
          const alt = urlParams.getAll("suburbs[]");
          if (alt.length > 0) existingValue = alt[0];
      }
      if (existingValue) input.value = existingValue;

      function applyFilter(term) {
          const searchTerm = term.trim().toLowerCase();
          box.innerHTML = "";
          const matches = [], nonMatches = [];
          labels.forEach(label => {
              const text = label.textContent.toLowerCase();
              if (text.includes(searchTerm)) {
                  matches.push(label.cloneNode(true));
              } else {
                  nonMatches.push(label.cloneNode(true));
              }
          });
          matches.concat(nonMatches).forEach(label => box.appendChild(label));
      }

      input.addEventListener("input", () => applyFilter(input.value));
      applyFilter(input.value);
  }
  
  function enableInterestCreation(){
    const inp=document.getElementById("interest-search"),
          box=document.getElementById("interest-options");
    if(!inp||!box) return;
    let btn=document.getElementById("add-interest-button");
    if(!btn){
      btn=document.createElement("button");
      btn.id="add-interest-button";
      btn.type="button";
      box.insertBefore(btn,box.firstChild);
    }
    inp.oninput=()=>{
      const q=inp.value.trim().toLowerCase(),lbls=Array.from(box.querySelectorAll("label"));
      let found=false;
      lbls.forEach(l=>{
        const m=l.textContent.toLowerCase().includes(q);
        l.style.display=m?"":"none"; if(m)found=true;
      });
      box.insertBefore(btn,box.firstChild);
      if(!found&&inp.value!==""){
        btn.textContent=`Add new interest: "${inp.value}"`;
        btn.style.display="block";
        btn.onclick=async()=>{
          const cap=inp.value.charAt(0).toUpperCase()+inp.value.slice(1).toLowerCase();
          const res=await fetch("add-interests.php",{
            method:"POST",
            headers:{"Content-Type":"application/x-www-form-urlencoded"},
            body:`interest=${encodeURIComponent(cap)}`
          });
          const j=await res.json();
          if(j.success){
            const nl=document.createElement("label");
            nl.innerHTML=`<input type="checkbox" name="interests[]" value="${j.id}" checked> ${cap}`;
            box.insertBefore(nl,btn.nextSibling);
            btn.style.display="none";
            inp.value="";
            lbls.forEach(l=>l.style.display="block");
          }
        };
      } else btn.style.display="none";
    };
  }
  
  function enableSortDropdown(){
    const f=document.getElementById("sort-form"),
          pa=document.getElementById("posts-area");
    if(!f||!pa) return;
    f.onchange=async e=>{
      e.preventDefault();
      const p=new URLSearchParams(new FormData(f));
      const r=await fetch("fetch-posts.php?"+p.toString(),{credentials:"same-origin"});
      pa.innerHTML=await r.text();
      bindPostClickActions();
      enablePostEditing();
      enablePostDeletion();
      enableEditSuburbDropdown();
    };
  }
  
  function bindPostClickActions(){
    const listArea = document.querySelector(".posts-area");
    if (!listArea) return;
  
    listArea.querySelectorAll(".post").forEach(el=>{
      el.onclick = e => {
        if (e.target.closest("button") || e.target.closest("form")) return;
        const id = el.dataset.postId;
        const params = new URLSearchParams(window.location.search);
        params.set("post", id);
        window.location = "discussion.php?" + params.toString();
      };
    });
  }
  
  
  function enablePostEditing(){
    document.querySelectorAll(".edit-post-button").forEach(btn=>{
      btn.onclick=()=>{
        const post=btn.closest(".post"),
              fc=post.querySelector(".post-content"),
              fm=post.querySelector(".edit-post-form"),
              o=fm.style.display==="block";
        fm.style.display=o?"none":"block";
        fc.style.display=o?"block":"none";
        btn.textContent=o?"Edit":"Cancel";
      };
    });
    document.querySelectorAll(".save-edit-button").forEach(btn=>{
      btn.onclick=async()=>{
        const fm=btn.closest("form"),
              pid=fm.dataset.postId,
              nc=fm.querySelector("textarea[name='edit_content']").value,
              s=fm.querySelector(".edit-suburb-hidden").value,
              ch=Array.from(fm.querySelectorAll("input[name='edit_interests[]']:checked")).map(i=>i.value);
        const fd=new FormData();
        fd.append("post_id",pid);
        fd.append("edit_content",nc);
        fd.append("edit_suburb",s);
        ch.forEach(i=>fd.append("edit_interests[]",i));
        const r=await fetch("edit-post.php",{method:"POST",body:fd});
        const j=await r.json();
        if(j.success){
          const p=btn.closest(".post").querySelector(".post-content p");
          if(p) p.textContent=nc;
          btn.closest(".edit-post-form").style.display="none";
          btn.closest(".post").querySelector(".edit-post-button").textContent="Edit";
          window.location.reload();
        } else alert(j.message);
      };
    });
  }
  
  function enableEditSuburbDropdown(){
    document.querySelectorAll(".edit-post-form").forEach(fm=>{
      const i=fm.querySelector(".edit-suburb-search"),
            l=fm.querySelector(".edit-suburb-options"),
            h=fm.querySelector(".edit-suburb-hidden");
      if(!i||!l||!h) return;
      const cur=l.querySelector(`[data-value="${h.value}"]`);
      if(cur) i.value=cur.textContent;
      i.onfocus=()=>l.style.display="block";
      i.oninput=()=>{
        const t=i.value.toLowerCase();
        l.querySelectorAll(".dropdown-item").forEach(di=>{
          di.style.display=di.textContent.toLowerCase().includes(t)?"block":"none";
        });
      };
      l.onclick=e=>{
        if(e.target.classList.contains("dropdown-item")){
          i.value=e.target.textContent;
          h.value=e.target.dataset.value;
          l.style.display="none";
        }
      };
      document.addEventListener("click",e=>{
        if(!fm.contains(e.target)) l.style.display="none";
      });
    });
  }
  
  function enablePostDeletion(){
    document.querySelectorAll(".delete-post-button").forEach(btn=>{
      btn.onclick = async e => {
        e.preventDefault();
        if (!confirm("Delete this post?")) return;
        const pid = btn.dataset.postId;
        const r   = await fetch("delete-post.php", {
          method: "POST",
          headers: {"Content-Type": "application/x-www-form-urlencoded"},
          body: `post_id=${pid}`
        });
        const j = await r.json();
        if (j.success) {
          window.location.reload();
        } else {
          alert(j.message || "Could not delete post.");
        }
      };
    });
  }
  
  
  function enableReplySubmission(){
    const f=document.getElementById("reply-form");
    if(!f) return;
    f.onsubmit=async e=>{
      e.preventDefault();
      const pid=new URLSearchParams(window.location.search).get("post"),
            c=f.querySelector("textarea").value.trim();
      if(!c) return;
      const fd=new FormData();
      fd.append("parentID",pid);
      fd.append("content",c);
      const r=await fetch("submit-reply.php",{method:"POST",body:fd});
      const j=await r.json();
      if(j.success) location.reload();
      else alert("Reply failed");
    };
  }
  
  function fetchReplies(pid){
    fetch("get-replies.php?parentID="+pid)
      .then(r=>r.json())
      .then(rs=>{
        const c=document.getElementById("replies-area");
        c.innerHTML=rs.length===0?"<p>No replies yet.</p>":"";
        rs.forEach(reply=>{
          const sb=reply.suburbName?` &middot; ${reply.suburbName}`:"";
          c.innerHTML+=`
            <div class="reply">
              <strong>${reply.display_name}</strong>${sb}<br>
              <small>${reply.timePosted}</small>
              <p>${reply.content}</p>
            </div>`;
        });
      })
      .catch(()=>document.getElementById("replies-area").innerHTML="<p>Error loading replies.</p>");
  }
  
  function enablePostFormReveal(){
    const f=document.querySelector(".post-form form");
    if(!f) return;
    const t=f.querySelector("textarea");
    t.onfocus=()=>f.classList.add("expanded");
    document.addEventListener("click",e=>{
      if(!f.contains(e.target)) f.classList.remove("expanded");
    });
  }

  function enablePollAJAX() {
    const panel = document.querySelector('.poll-panel');
    if (!panel) return;

    panel.querySelectorAll('form.poll-form, #time-form').forEach(form => {
      form.addEventListener('submit', e => {
        e.preventDefault();
        const data = new FormData(form);
        const params = new URLSearchParams(window.location.search);
        params.set('ajax_poll', '1');
        const url = 'discussion.php?' + params.toString();
        fetch(url, {
          method: 'POST',
          body: data,
          credentials: 'same-origin'
        })
        .then(r => r.text())
        .then(html => {
          panel.innerHTML = html;
          enablePollAJAX();
          enableOptionAddition();
        });
      });
    });
  }  

  function enableOptionAddition() {
    document.querySelectorAll('.add-option-form').forEach(form => {
      form.addEventListener('submit', e => {
        e.preventDefault();
        const data = new FormData(form);
        const params = new URLSearchParams(window.location.search);
        params.set('ajax_poll', '1');
        fetch('discussion.php?' + params.toString(), {
          method: 'POST',
          body: data,
          credentials: 'same-origin'
        })
        .then(res => res.text())
        .then(html => {
          const panel = document.querySelector('.poll-panel');
          if (panel) {
            panel.innerHTML = html;
            enablePollAJAX();       
            enableOptionAddition(); 
          }
        });
      });
    });
  }

  function enableQuestionFormToggle() {
    const toggleBtn = document.getElementById("toggle-question-form");
    const formContainer = document.getElementById("question-form-container");
  
    if (!toggleBtn || !formContainer) return;
  
    toggleBtn.addEventListener("click", () => {
      const isVisible = formContainer.style.display === "block";
      formContainer.style.display = isVisible ? "none" : "block";
      toggleBtn.textContent = isVisible ? "Add a New Question" : "Hide Question Form";
    });
  }

  function clearFilters() {
    const form = document.getElementById('sort-form');
    if (!form) return;

    const fieldsToClear = ["title", "content", "date_oldest", "date_newest", "sort"];
    fieldsToClear.forEach(name => {
      const field = form.querySelector(`[name="${name}"]`);
      if (field) {
        if (field.tagName === "SELECT") {
          field.selectedIndex = 0;
        } else {
          field.value = '';
        }
      }
    });

    form.submit();
  }

  function enableDynamicInterestBox() {
    const rows = document.querySelectorAll(".interest-input-row");
    rows.forEach(row => {
      const input = row.querySelector("input");
      const button = row.querySelector("button");
      const list = row.parentElement.querySelector(".interest-scroll-box");
      if (!input || !button || !list) return;
  
      document.addEventListener("click", e => {
        if (!input.contains(e.target) && !list.contains(e.target) && !button.contains(e.target)) {
          list.style.display = "none";
        }
      });
  
      input.addEventListener("focus", () => {
        list.querySelectorAll(".interest-checkbox").forEach(cb => cb.style.display = "block");
        list.style.display = "block";
      });
  
      input.addEventListener("input", () => {
        const term = input.value.trim().toLowerCase();
        list.querySelectorAll(".interest-checkbox").forEach(cb => {
          cb.style.display = cb.textContent.toLowerCase().includes(term) ? "block" : "none";
        });
      });
  
      button.addEventListener("click", () => {
        const raw = input.value.trim();
        if (raw === "") {
          alert("Cannot add an empty interest.");
          return;
        }
        const hobby = raw.charAt(0).toUpperCase() + raw.slice(1).toLowerCase();
        fetch("add-interests.php", {
          method: "POST",
          headers: { "Content-Type": "application/x-www-form-urlencoded" },
          body: "interest=" + encodeURIComponent(hobby)
        })
        .then(r => r.json())
        .then(data => {
          if (!data.success) {
            alert(data.message || "Could not add interest.");
            return;
          }
          const exists = list.querySelector(`input[value="${data.id}"]`);
          if (exists) {
            exists.checked = true;
            input.value = "";
            list.style.display = "block";
            return;
          }
          const wrapper = document.createElement("div");
          wrapper.className = "interest-checkbox";
          wrapper.innerHTML = `
            <label>
              <input type="checkbox" name="interests[]" value="${data.id}" checked>
              ${data.hobby}
            </label>`;
          list.appendChild(wrapper);
          input.value = "";
          list.style.display = "block";
        })
        .catch(() => alert("Server error. Try again."));
      });
    });
  }  