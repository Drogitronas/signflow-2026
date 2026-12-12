/* Shared feed logic for wander.html and profile.html
 *
 * Feed.init({
 *   mine: false,            // true = only the logged-in user's posts
 *   feedId: 'postsFeed',
 *   onAuth(user) {},        // called once with the auth_check.php result
 *   onPosts(posts) {}       // called after posts are loaded
 * });
 */
const Feed = (function () {
    let currentUser = { prisijunges: false };

    function esc(value) {
        const d = document.createElement('div');
        d.textContent = value == null ? '' : String(value);
        return d.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    async function postJSON(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        });
        return res.json();
    }

    // ---------- Reactions ----------
    async function toggleReaction(postId, type, button) {
        try {
            const data = await postJSON('../php/toggle_reaction.php', { post_id: postId, reaction_type: type });
            if (data.status !== 'success') {
                alert(data.message || 'Klaida');
                return;
            }
            const span = document.getElementById(`${type}-count-${postId}`);
            if (span) span.textContent = data.total;

            if (button) {
                if (type === 'like') button.textContent = data.action === 'added' ? '♥' : '♡';
                if (type === 'clover') button.textContent = data.action === 'added' ? '♣' : '♧';
                if (type === 'repost') button.classList.toggle('active', data.action === 'added');
            }
        } catch (err) {
            console.error('Klaida:', err);
        }
    }

    // ---------- Comments ----------
    function commentHTML(c) {
        return `
            <div class="commentItem" style="display:flex; gap:8px; margin-bottom:8px;">
                <img src="${esc(c.profile_image)}" alt="" width="28" height="28"
                     style="border-radius:50%; object-fit:cover;">
                <div>
                    <strong>${esc(c.username)}</strong>
                    <small class="text-muted"> · ${esc(c.created_at)}</small>
                    <div>${esc(c.content)}</div>
                </div>
            </div>`;
    }

    async function loadComments(postId, listEl) {
        listEl.innerHTML = '<small class="text-muted">Loading...</small>';
        try {
            const res = await fetch(`../php/get_comments.php?post_id=${postId}`);
            const comments = await res.json();
            listEl.innerHTML = comments.length
                ? comments.map(commentHTML).join('')
                : '<small class="text-muted">No comments yet.</small>';
        } catch (err) {
            listEl.innerHTML = '<small class="text-danger">Could not load comments.</small>';
            console.error(err);
        }
    }

    function wireComments(el, post) {
        const section = el.querySelector('.commentsSection');
        const list = el.querySelector('.commentsList');
        const form = el.querySelector('.commentForm');
        const input = form.querySelector('input');
        let loaded = false;

        el.querySelector('.commentToggle').addEventListener('click', () => {
            const open = section.style.display === 'none';
            section.style.display = open ? 'block' : 'none';
            if (open && !loaded) {
                loaded = true;
                loadComments(post.id, list);
            }
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const content = input.value.trim();
            if (!content) return;
            try {
                const data = await postJSON('../php/add_comment.php', { post_id: post.id, content });
                if (data.status !== 'success') {
                    alert(data.message || 'Klaida');
                    return;
                }
                if (list.querySelector('.text-muted') && !list.querySelector('.commentItem')) list.innerHTML = '';
                list.insertAdjacentHTML('beforeend', commentHTML(data.comment));
                document.getElementById(`comment-count-${post.id}`).textContent = data.total;
                input.value = '';
            } catch (err) {
                console.error(err);
            }
        });
    }

    // ---------- Views (counted once, when the post is actually seen) ----------
    let viewObserver = null;
    function observeView(el, post) {
        if (!currentUser.prisijunges || Number(post.user_viewed) > 0) return;
        if (!('IntersectionObserver' in window)) return;
        if (!viewObserver) {
            viewObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;
                    viewObserver.unobserve(entry.target);
                    toggleReaction(Number(entry.target.dataset.postId), 'view', null);
                });
            }, { threshold: 0.6 });
        }
        viewObserver.observe(el);
    }

    // ---------- Rendering ----------
    function renderPost(post) {
        const el = document.createElement('div');
        el.className = 'message';
        el.dataset.postId = post.id;

        const heart = Number(post.user_liked) > 0 ? '♥' : '♡';
        const clover = Number(post.user_clovered) > 0 ? '♣' : '♧';
        const image = post.image
            ? `<div class="postImage"><img src="${esc(post.image)}" class="img-fluid rounded mt-2" alt="Post image"></div>`
            : '';
        const text = post.content ? `<p>${esc(post.content)}</p>` : '';
        const isOwner = currentUser.prisijunges && Number(post.user_id) === Number(currentUser.users_id);
        const followBtn = (currentUser.prisijunges && !isOwner)
            ? `<button type="button" class="btn btn-outline-dark btn-sm followBtn ml-2 py-0" data-user="${post.user_id}">${Number(post.author_followed) > 0 ? 'Following' : 'Follow'}</button>`
            : '';
        const deleteBtn = isOwner
            ? `<div class="action"><button type="button" class="deleteBtn" title="Delete post">🗑</button></div>`
            : '';

        el.innerHTML = `
            <div class="firstRowChat">
                <div class="userPhoto"><a href="profile.html?id=${post.user_id}"><img src="${esc(post.profile_image || 'unkown.png')}" alt="" /></a></div>
                <div class="user">
                    <div class="userName">
                        <a href="profile.html?id=${post.user_id}">${esc(post.username)}</a>
                        <span class="userHandle">@${esc(post.username)} · ${esc(post.created_at)}</span>
                        ${followBtn}
                    </div>
                </div>
            </div>

            <div class="messageContents">${text}${image}</div>

            <div class="postActions">
                <div class="action">
                    <button type="button" class="commentToggle" title="Comments">☁</button>
                    <span id="comment-count-${post.id}">${post.comment_count}</span>
                </div>
                <div class="action">
                    <button type="button" data-type="repost" title="Repost">⇄</button>
                    <span id="repost-count-${post.id}">${post.repost_count}</span>
                </div>
                <div class="action">
                    <button type="button" data-type="like" title="Like">${heart}</button>
                    <span id="like-count-${post.id}">${post.like_count}</span>
                </div>
                <div class="action">
                    <button type="button" disabled title="Views" style="cursor:default;">👁</button>
                    <span id="view-count-${post.id}">${post.view_count}</span>
                </div>
                <div class="action">
                    <button type="button" data-type="clover" title="Clover">${clover}</button>
                    <span id="clover-count-${post.id}">${post.clover_count}</span>
                </div>
                ${deleteBtn}
            </div>

            <div class="commentsSection" style="display:none; margin-top:10px;">
                <div class="commentsList"></div>
                <form class="commentForm" style="display:flex; gap:6px; margin-top:6px;">
                    <input type="text" class="form-control form-control-sm" maxlength="500"
                           placeholder="Write a comment..." required>
                    <button type="submit" class="btn btn-dark btn-sm">Send</button>
                </form>
            </div>`;

        el.querySelectorAll('button[data-type]').forEach(btn => {
            btn.addEventListener('click', () => toggleReaction(post.id, btn.dataset.type, btn));
        });
        const del = el.querySelector('.deleteBtn');
        if (del) {
            del.addEventListener('click', async () => {
                if (!confirm('Delete this post?')) return;
                try {
                    const data = await postJSON('../php/delete_post.php', { post_id: post.id });
                    if (data.status !== 'success') { alert(data.message || 'Klaida'); return; }
                    el.remove();
                    document.dispatchEvent(new CustomEvent('feed:postDeleted'));
                } catch (err) { console.error(err); }
            });
        }
        const fb = el.querySelector('.followBtn');
        if (fb) {
            fb.addEventListener('click', async () => {
                const data = await toggleFollow(post.user_id, null);
                if (!data) return;
                // keep every post by the same author in sync
                document.querySelectorAll(`.followBtn[data-user="${post.user_id}"]`)
                    .forEach(b => { b.textContent = data.following ? 'Following' : 'Follow'; });
            });
        }
        wireComments(el, post);
        observeView(el, post);
        return el;
    }

    async function init(opts = {}) {
        const { mine = false, userId = 0, q = '', feedId = 'postsFeed', onAuth, onPosts } = opts;

        try {
            const res = await fetch('../php/auth_check.php');
            currentUser = await res.json();
        } catch (err) {
            console.error('Klaida tikrinant prisijungimą:', err);
            currentUser = { prisijunges: false };
        }
        if (onAuth) onAuth(currentUser);

        const feed = document.getElementById(feedId);
        if (!feed) return;

        try {
            const params = new URLSearchParams();
            if (mine) params.set('mine', '1');
            if (userId) params.set('user_id', userId);
            if (q) params.set('q', q);
            const qs = params.toString();
            const res = await fetch('../php/get_posts.php' + (qs ? '?' + qs : ''));
            const posts = await res.json();
            if (!Array.isArray(posts)) {
                throw new Error(posts && posts.error ? posts.error : 'Unexpected response from server');
            }
            feed.innerHTML = '';
            if (!posts.length) {
                feed.innerHTML = q ? `<p class="text-muted p-3">No posts match "${esc(q)}".</p>` : '<p class="text-muted p-3">No posts yet.</p>';
            }
            posts.forEach(p => feed.appendChild(renderPost(p)));
            if (onPosts) onPosts(posts);
        } catch (err) {
            console.error('Klaida užkraunant įrašus:', err);
            feed.innerHTML = `<p class="text-danger p-3">Could not load posts: ${esc(err.message)}<br><small>Open ../php/get_posts.php in your browser to see details.</small></p>`;
        }
    }

    // ---------- Follow ----------
    async function toggleFollow(userId, button) {
        try {
            const data = await postJSON('../php/toggle_follow.php', { user_id: userId });
            if (data.status !== 'success') { alert(data.message || 'Klaida'); return null; }
            if (button) button.textContent = data.following ? 'Following' : 'Follow';
            return data;
        } catch (err) { console.error(err); return null; }
    }

    function renderUsers(box, users, emptyMsg) {
        if (!users.length) {
            box.innerHTML = `<p class="text-muted small p-2">${esc(emptyMsg)}</p>`;
            return;
        }
        box.innerHTML = '';
        users.forEach(u => {
            const row = document.createElement('div');
            row.className = 'whoToFollow';
            row.innerHTML = `
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <a href="profile.html?id=${u.id}" class="d-flex align-items-center" style="color:inherit; text-decoration:none;">
                        <div class="followPhoto mr-2">
                            <img src="${esc(u.profile_image)}" alt="" class="rounded-circle"
                                 width="40" height="40" style="object-fit:cover;" />
                        </div>
                        <div>
                            <div class="font-weight-bold">${esc(u.username)}</div>
                            <div class="text-muted small">@${esc(u.username)}</div>
                        </div>
                    </a>
                    <button type="button" class="btn btn-dark rounded-pill btn-sm">${u.is_following ? 'Following' : 'Follow'}</button>
                </div>`;
            const btn = row.querySelector('button');
            btn.addEventListener('click', () => toggleFollow(u.id, btn));
            box.appendChild(row);
        });
    }

    async function loadSuggestions(containerId) {
        const box = document.getElementById(containerId);
        if (!box) return;
        try {
            const res = await fetch('../php/get_users.php');
            renderUsers(box, await res.json(), 'No suggestions right now.');
        } catch (err) {
            console.error(err);
            box.innerHTML = '';
        }
    }

    async function loadPeople(q, containerId) {
        const box = document.getElementById(containerId);
        if (!box || !q) return;
        try {
            const res = await fetch('../php/get_users.php?q=' + encodeURIComponent(q));
            const users = await res.json();
            if (!users.length) { box.innerHTML = ''; return; }
            box.innerHTML = '<h6 class="px-2 pt-2">People</h6><div class="peopleList px-2"></div>';
            renderUsers(box.querySelector('.peopleList'), users, '');
        } catch (err) {
            console.error(err);
        }
    }

    return { init, toggleReaction, toggleFollow, loadSuggestions, loadPeople, esc, getUser: () => currentUser };
})();
