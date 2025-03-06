(function (factory) {
    typeof define === 'function' && define.amd ? define(factory) :
    factory();
})((function () { 'use strict';

    function noop() { }
    function run(fn) {
        return fn();
    }
    function blank_object() {
        return Object.create(null);
    }
    function run_all(fns) {
        fns.forEach(run);
    }
    function is_function(thing) {
        return typeof thing === 'function';
    }
    function safe_not_equal(a, b) {
        return a != a ? b == b : a !== b || ((a && typeof a === 'object') || typeof a === 'function');
    }
    let src_url_equal_anchor;
    function src_url_equal(element_src, url) {
        if (!src_url_equal_anchor) {
            src_url_equal_anchor = document.createElement('a');
        }
        src_url_equal_anchor.href = url;
        return element_src === src_url_equal_anchor.href;
    }
    function is_empty(obj) {
        return Object.keys(obj).length === 0;
    }
    function action_destroyer(action_result) {
        return action_result && is_function(action_result.destroy) ? action_result.destroy : noop;
    }
    function append(target, node) {
        target.appendChild(node);
    }
    function insert(target, node, anchor) {
        target.insertBefore(node, anchor || null);
    }
    function detach(node) {
        node.parentNode.removeChild(node);
    }
    function element(name) {
        return document.createElement(name);
    }
    function svg_element(name) {
        return document.createElementNS('http://www.w3.org/2000/svg', name);
    }
    function text(data) {
        return document.createTextNode(data);
    }
    function space() {
        return text(' ');
    }
    function empty() {
        return text('');
    }
    function listen(node, event, handler, options) {
        node.addEventListener(event, handler, options);
        return () => node.removeEventListener(event, handler, options);
    }
    function prevent_default(fn) {
        return function (event) {
            event.preventDefault();
            // @ts-ignore
            return fn.call(this, event);
        };
    }
    function stop_propagation(fn) {
        return function (event) {
            event.stopPropagation();
            // @ts-ignore
            return fn.call(this, event);
        };
    }
    function attr(node, attribute, value) {
        if (value == null)
            node.removeAttribute(attribute);
        else if (node.getAttribute(attribute) !== value)
            node.setAttribute(attribute, value);
    }
    function xlink_attr(node, attribute, value) {
        node.setAttributeNS('http://www.w3.org/1999/xlink', attribute, value);
    }
    function children(element) {
        return Array.from(element.childNodes);
    }
    function set_data(text, data) {
        data = '' + data;
        if (text.wholeText !== data)
            text.data = data;
    }
    function set_style(node, key, value, important) {
        if (value === null) {
            node.style.removeProperty(key);
        }
        else {
            node.style.setProperty(key, value, important ? 'important' : '');
        }
    }
    function toggle_class(element, name, toggle) {
        element.classList[toggle ? 'add' : 'remove'](name);
    }
    class HtmlTag {
        constructor(is_svg = false) {
            this.is_svg = false;
            this.is_svg = is_svg;
            this.e = this.n = null;
        }
        c(html) {
            this.h(html);
        }
        m(html, target, anchor = null) {
            if (!this.e) {
                if (this.is_svg)
                    this.e = svg_element(target.nodeName);
                else
                    this.e = element(target.nodeName);
                this.t = target;
                this.c(html);
            }
            this.i(anchor);
        }
        h(html) {
            this.e.innerHTML = html;
            this.n = Array.from(this.e.childNodes);
        }
        i(anchor) {
            for (let i = 0; i < this.n.length; i += 1) {
                insert(this.t, this.n[i], anchor);
            }
        }
        p(html) {
            this.d();
            this.h(html);
            this.i(this.a);
        }
        d() {
            this.n.forEach(detach);
        }
    }
    function attribute_to_object(attributes) {
        const result = {};
        for (const attribute of attributes) {
            result[attribute.name] = attribute.value;
        }
        return result;
    }

    let current_component;
    function set_current_component(component) {
        current_component = component;
    }
    function get_current_component() {
        if (!current_component)
            throw new Error('Function called outside component initialization');
        return current_component;
    }
    function onMount(fn) {
        get_current_component().$$.on_mount.push(fn);
    }
    // TODO figure out if we still want to support
    // shorthand events, or if we want to implement
    // a real bubbling mechanism
    function bubble(component, event) {
        const callbacks = component.$$.callbacks[event.type];
        if (callbacks) {
            // @ts-ignore
            callbacks.slice().forEach(fn => fn.call(this, event));
        }
    }

    const dirty_components = [];
    const binding_callbacks = [];
    const render_callbacks = [];
    const flush_callbacks = [];
    const resolved_promise = Promise.resolve();
    let update_scheduled = false;
    function schedule_update() {
        if (!update_scheduled) {
            update_scheduled = true;
            resolved_promise.then(flush);
        }
    }
    function tick() {
        schedule_update();
        return resolved_promise;
    }
    function add_render_callback(fn) {
        render_callbacks.push(fn);
    }
    // flush() calls callbacks in this order:
    // 1. All beforeUpdate callbacks, in order: parents before children
    // 2. All bind:this callbacks, in reverse order: children before parents.
    // 3. All afterUpdate callbacks, in order: parents before children. EXCEPT
    //    for afterUpdates called during the initial onMount, which are called in
    //    reverse order: children before parents.
    // Since callbacks might update component values, which could trigger another
    // call to flush(), the following steps guard against this:
    // 1. During beforeUpdate, any updated components will be added to the
    //    dirty_components array and will cause a reentrant call to flush(). Because
    //    the flush index is kept outside the function, the reentrant call will pick
    //    up where the earlier call left off and go through all dirty components. The
    //    current_component value is saved and restored so that the reentrant call will
    //    not interfere with the "parent" flush() call.
    // 2. bind:this callbacks cannot trigger new flush() calls.
    // 3. During afterUpdate, any updated components will NOT have their afterUpdate
    //    callback called a second time; the seen_callbacks set, outside the flush()
    //    function, guarantees this behavior.
    const seen_callbacks = new Set();
    let flushidx = 0; // Do *not* move this inside the flush() function
    function flush() {
        const saved_component = current_component;
        do {
            // first, call beforeUpdate functions
            // and update components
            while (flushidx < dirty_components.length) {
                const component = dirty_components[flushidx];
                flushidx++;
                set_current_component(component);
                update(component.$$);
            }
            set_current_component(null);
            dirty_components.length = 0;
            flushidx = 0;
            while (binding_callbacks.length)
                binding_callbacks.pop()();
            // then, once components are updated, call
            // afterUpdate functions. This may cause
            // subsequent updates...
            for (let i = 0; i < render_callbacks.length; i += 1) {
                const callback = render_callbacks[i];
                if (!seen_callbacks.has(callback)) {
                    // ...so guard against infinite loops
                    seen_callbacks.add(callback);
                    callback();
                }
            }
            render_callbacks.length = 0;
        } while (dirty_components.length);
        while (flush_callbacks.length) {
            flush_callbacks.pop()();
        }
        update_scheduled = false;
        seen_callbacks.clear();
        set_current_component(saved_component);
    }
    function update($$) {
        if ($$.fragment !== null) {
            $$.update();
            run_all($$.before_update);
            const dirty = $$.dirty;
            $$.dirty = [-1];
            $$.fragment && $$.fragment.p($$.ctx, dirty);
            $$.after_update.forEach(add_render_callback);
        }
    }
    const outroing = new Set();
    function transition_in(block, local) {
        if (block && block.i) {
            outroing.delete(block);
            block.i(local);
        }
    }

    const globals = (typeof window !== 'undefined'
        ? window
        : typeof globalThis !== 'undefined'
            ? globalThis
            : global);

    function destroy_block(block, lookup) {
        block.d(1);
        lookup.delete(block.key);
    }
    function update_keyed_each(old_blocks, dirty, get_key, dynamic, ctx, list, lookup, node, destroy, create_each_block, next, get_context) {
        let o = old_blocks.length;
        let n = list.length;
        let i = o;
        const old_indexes = {};
        while (i--)
            old_indexes[old_blocks[i].key] = i;
        const new_blocks = [];
        const new_lookup = new Map();
        const deltas = new Map();
        i = n;
        while (i--) {
            const child_ctx = get_context(ctx, list, i);
            const key = get_key(child_ctx);
            let block = lookup.get(key);
            if (!block) {
                block = create_each_block(key, child_ctx);
                block.c();
            }
            else if (dynamic) {
                block.p(child_ctx, dirty);
            }
            new_lookup.set(key, new_blocks[i] = block);
            if (key in old_indexes)
                deltas.set(key, Math.abs(i - old_indexes[key]));
        }
        const will_move = new Set();
        const did_move = new Set();
        function insert(block) {
            transition_in(block, 1);
            block.m(node, next);
            lookup.set(block.key, block);
            next = block.first;
            n--;
        }
        while (o && n) {
            const new_block = new_blocks[n - 1];
            const old_block = old_blocks[o - 1];
            const new_key = new_block.key;
            const old_key = old_block.key;
            if (new_block === old_block) {
                // do nothing
                next = new_block.first;
                o--;
                n--;
            }
            else if (!new_lookup.has(old_key)) {
                // remove old block
                destroy(old_block, lookup);
                o--;
            }
            else if (!lookup.has(new_key) || will_move.has(new_key)) {
                insert(new_block);
            }
            else if (did_move.has(old_key)) {
                o--;
            }
            else if (deltas.get(new_key) > deltas.get(old_key)) {
                did_move.add(new_key);
                insert(new_block);
            }
            else {
                will_move.add(old_key);
                o--;
            }
        }
        while (o--) {
            const old_block = old_blocks[o];
            if (!new_lookup.has(old_block.key))
                destroy(old_block, lookup);
        }
        while (n)
            insert(new_blocks[n - 1]);
        return new_blocks;
    }
    function mount_component(component, target, anchor, customElement) {
        const { fragment, on_mount, on_destroy, after_update } = component.$$;
        fragment && fragment.m(target, anchor);
        if (!customElement) {
            // onMount happens before the initial afterUpdate
            add_render_callback(() => {
                const new_on_destroy = on_mount.map(run).filter(is_function);
                if (on_destroy) {
                    on_destroy.push(...new_on_destroy);
                }
                else {
                    // Edge case - component was destroyed immediately,
                    // most likely as a result of a binding initialising
                    run_all(new_on_destroy);
                }
                component.$$.on_mount = [];
            });
        }
        after_update.forEach(add_render_callback);
    }
    function destroy_component(component, detaching) {
        const $$ = component.$$;
        if ($$.fragment !== null) {
            run_all($$.on_destroy);
            $$.fragment && $$.fragment.d(detaching);
            // TODO null out other refs, including component.$$ (but need to
            // preserve final state?)
            $$.on_destroy = $$.fragment = null;
            $$.ctx = [];
        }
    }
    function make_dirty(component, i) {
        if (component.$$.dirty[0] === -1) {
            dirty_components.push(component);
            schedule_update();
            component.$$.dirty.fill(0);
        }
        component.$$.dirty[(i / 31) | 0] |= (1 << (i % 31));
    }
    function init(component, options, instance, create_fragment, not_equal, props, append_styles, dirty = [-1]) {
        const parent_component = current_component;
        set_current_component(component);
        const $$ = component.$$ = {
            fragment: null,
            ctx: null,
            // state
            props,
            update: noop,
            not_equal,
            bound: blank_object(),
            // lifecycle
            on_mount: [],
            on_destroy: [],
            on_disconnect: [],
            before_update: [],
            after_update: [],
            context: new Map(options.context || (parent_component ? parent_component.$$.context : [])),
            // everything else
            callbacks: blank_object(),
            dirty,
            skip_bound: false,
            root: options.target || parent_component.$$.root
        };
        append_styles && append_styles($$.root);
        let ready = false;
        $$.ctx = instance
            ? instance(component, options.props || {}, (i, ret, ...rest) => {
                const value = rest.length ? rest[0] : ret;
                if ($$.ctx && not_equal($$.ctx[i], $$.ctx[i] = value)) {
                    if (!$$.skip_bound && $$.bound[i])
                        $$.bound[i](value);
                    if (ready)
                        make_dirty(component, i);
                }
                return ret;
            })
            : [];
        $$.update();
        ready = true;
        run_all($$.before_update);
        // `false` as a special case of no DOM component
        $$.fragment = create_fragment ? create_fragment($$.ctx) : false;
        if (options.target) {
            if (options.hydrate) {
                const nodes = children(options.target);
                // eslint-disable-next-line @typescript-eslint/no-non-null-assertion
                $$.fragment && $$.fragment.l(nodes);
                nodes.forEach(detach);
            }
            else {
                // eslint-disable-next-line @typescript-eslint/no-non-null-assertion
                $$.fragment && $$.fragment.c();
            }
            if (options.intro)
                transition_in(component.$$.fragment);
            mount_component(component, options.target, options.anchor, options.customElement);
            flush();
        }
        set_current_component(parent_component);
    }
    let SvelteElement;
    if (typeof HTMLElement === 'function') {
        SvelteElement = class extends HTMLElement {
            constructor() {
                super();
                this.attachShadow({ mode: 'open' });
            }
            connectedCallback() {
                const { on_mount } = this.$$;
                this.$$.on_disconnect = on_mount.map(run).filter(is_function);
                // @ts-ignore todo: improve typings
                for (const key in this.$$.slotted) {
                    // @ts-ignore todo: improve typings
                    this.appendChild(this.$$.slotted[key]);
                }
            }
            attributeChangedCallback(attr, _oldValue, newValue) {
                this[attr] = newValue;
            }
            disconnectedCallback() {
                run_all(this.$$.on_disconnect);
            }
            $destroy() {
                destroy_component(this, 1);
                this.$destroy = noop;
            }
            $on(type, callback) {
                // TODO should this delegate to addEventListener?
                const callbacks = (this.$$.callbacks[type] || (this.$$.callbacks[type] = []));
                callbacks.push(callback);
                return () => {
                    const index = callbacks.indexOf(callback);
                    if (index !== -1)
                        callbacks.splice(index, 1);
                };
            }
            $set($$props) {
                if (this.$$set && !is_empty($$props)) {
                    this.$$.skip_bound = true;
                    this.$$set($$props);
                    this.$$.skip_bound = false;
                }
            }
        };
    }

    function sizeLabel(byte, unit = "mb") {
      let alignment = 1;
      if ("kb" === unit.toLowerCase()) {
        alignment = 1024;
      } else if ("mb" === unit.toLowerCase()) {
        alignment = 1024 * 1024;
      } else if ("gb" === unit.toLowerCase()) {
        alignment = 1024 * 1024 * 1024;
      }
      let size = byte / alignment;
      return comma((Math.ceil(size * 10) / 10).toFixed(1)) + unit.toUpperCase();
    }
    function comma(num) {
      let part = String(num).match(/^(\d+)(.*)$/);
      let result = part[1].replace(/(\d)(?=(\d\d\d)+(?!\d))/g, "$1,");
      if (part[2].length)
        result += part[2];
      return result;
    }

    class Afile {
      constructor(setdata) {
        this.state = setdata.state;
        this.src = setdata.src;
        this.filename = setdata.filename;
        this.size = setdata.size;
        this.before_size = setdata.before_size;
        this.checked_delete = setdata.checked_delete;
        this.message = setdata.message;
        this.temped_name = setdata.temped_name;
        this.saved_name = setdata.saved_name;
        this.inputfile = setdata.inputfile;
        this.width = setdata.width;
        this.height = setdata.height;
        this.aspect = setdata.aspect;
      }
      show_filename() {
        if (this.filename)
          return this.filename;
        if (!this.src)
          return "";
        let matches;
        if (matches = this.src.match(/([^\/\\]+)$/))
          return matches[1];
      }
      show_size() {
        if (this.before_size) {
          return sizeLabel(this.before_size) + "\u2192" + sizeLabel(this.size);
        } else {
          return sizeLabel(this.size);
        }
      }
      is_image() {
        const filename = this.show_filename();
        return !!filename.match(/\.(jpe?g|png|gif|webp)$/i);
      }
      is_video() {
        const filename = this.show_filename();
        return !!filename.match(/\.(mp4|webm|og[mvg])$/i);
      }
      is_audio() {
        const filename = this.show_filename();
        return !!filename.match(/\.(mp3|wav)$/i);
      }
      is_media() {
        return this.is_image() || this.is_video() || this.is_audio();
      }
      is_archive() {
        const filename = this.show_filename();
        return !!filename.match(/\.(zip|lzh|7z|tar|gz)$/i);
      }
      get_icon_type() {
        const filename = this.show_filename();
        if (filename.match(/docx?$/i))
          return "word";
        else if (filename.match(/xlsx?$/i))
          return "excel";
        else if (filename.match(/pptx?$/i))
          return "powerpoint";
        else if (filename.match(/pdf$/i))
          return "pdf";
        else if (this.is_archive())
          return "archive";
        else if (this.is_image())
          return "image";
        else if (this.is_video())
          return "video";
        else if (this.is_audio())
          return "audio";
        return "other";
      }
      show_icon() {
        return '<svg><use xlink:href="#' + this.get_icon_type() + '"/></svg>';
      }
    }

    /* src\kz-file.svelte generated by Svelte v3.50.1 */

    const { document: document_1 } = globals;

    function get_each_context(ctx, list, i) {
    	const child_ctx = ctx.slice();
    	child_ctx[81] = list[i];
    	child_ctx[82] = list;
    	child_ctx[83] = i;
    	return child_ctx;
    }

    // (550:0) {#if cssfile}
    function create_if_block_27(ctx) {
    	let link;

    	return {
    		c() {
    			link = element("link");
    			attr(link, "rel", "stylesheet");
    			attr(link, "href", /*cssfile*/ ctx[11]);
    		},
    		m(target, anchor) {
    			insert(target, link, anchor);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*cssfile*/ 2048) {
    				attr(link, "href", /*cssfile*/ ctx[11]);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(link);
    		}
    	};
    }

    // (566:2) {#if afiles && afiles.length}
    function create_if_block_8(ctx) {
    	let ul;
    	let each_blocks = [];
    	let each_1_lookup = new Map();
    	let each_value = /*afiles*/ ctx[12];
    	const get_key = ctx => /*afile*/ ctx[81];

    	for (let i = 0; i < each_value.length; i += 1) {
    		let child_ctx = get_each_context(ctx, each_value, i);
    		let key = get_key(child_ctx);
    		each_1_lookup.set(key, each_blocks[i] = create_each_block(key, child_ctx));
    	}

    	return {
    		c() {
    			ul = element("ul");

    			for (let i = 0; i < each_blocks.length; i += 1) {
    				each_blocks[i].c();
    			}
    		},
    		m(target, anchor) {
    			insert(target, ul, anchor);

    			for (let i = 0; i < each_blocks.length; i += 1) {
    				each_blocks[i].m(ul, null);
    			}

    			/*ul_binding*/ ctx[63](ul);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*afiles, theme, clickDelete, editable, view, doClick, width, height*/ 805311594 | dirty[1] & /*doCancel, doEditor, show_public_filename*/ 11) {
    				each_value = /*afiles*/ ctx[12];
    				each_blocks = update_keyed_each(each_blocks, dirty, get_key, 1, ctx, each_value, each_1_lookup, ul, destroy_block, create_each_block, null, get_each_context);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(ul);

    			for (let i = 0; i < each_blocks.length; i += 1) {
    				each_blocks[i].d();
    			}

    			/*ul_binding*/ ctx[63](null);
    		}
    	};
    }

    // (682:3) {:else}
    function create_else_block_5(ctx) {
    	let li;

    	return {
    		c() {
    			li = element("li");

    			li.innerHTML = `<svg><use xlink:href="#caution"></use></svg> 
				<span>ファイル情報に state キーがありません。</span> 
			`;

    			attr(li, "class", "init-error");
    		},
    		m(target, anchor) {
    			insert(target, li, anchor);
    		},
    		p: noop,
    		d(detaching) {
    			if (detaching) detach(li);
    		}
    	};
    }

    // (569:3) {#if afile.state}
    function create_if_block_9(ctx) {
    	let show_if = undefined === /*view*/ ctx[3] || undefined !== /*view*/ ctx[3] && ['temped', 'saved', 'saved_delete', 'noexist'].includes(/*afile*/ ctx[81].state);
    	let if_block_anchor;
    	let if_block = show_if && create_if_block_10(ctx);

    	return {
    		c() {
    			if (if_block) if_block.c();
    			if_block_anchor = empty();
    		},
    		m(target, anchor) {
    			if (if_block) if_block.m(target, anchor);
    			insert(target, if_block_anchor, anchor);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*view, afiles*/ 4104) show_if = undefined === /*view*/ ctx[3] || undefined !== /*view*/ ctx[3] && ['temped', 'saved', 'saved_delete', 'noexist'].includes(/*afile*/ ctx[81].state);

    			if (show_if) {
    				if (if_block) {
    					if_block.p(ctx, dirty);
    				} else {
    					if_block = create_if_block_10(ctx);
    					if_block.c();
    					if_block.m(if_block_anchor.parentNode, if_block_anchor);
    				}
    			} else if (if_block) {
    				if_block.d(1);
    				if_block = null;
    			}
    		},
    		d(detaching) {
    			if (if_block) if_block.d(detaching);
    			if (detaching) detach(if_block_anchor);
    		}
    	};
    }

    // (570:3) {#if undefined===view || (undefined!==view && ['temped','saved','saved_delete','noexist'].includes(afile.state))}
    function create_if_block_10(ctx) {
    	let li;
    	let t0;
    	let div2;
    	let div0;
    	let div0_title_value;
    	let t1;
    	let div1;
    	let t2;
    	let t3;
    	let t4;
    	let li_class_value;
    	let if_block0 = 'thumb' === /*theme*/ ctx[1] && create_if_block_23(ctx);

    	function select_block_type_3(ctx, dirty) {
    		if (/*afile*/ ctx[81].src && 'noexist' !== /*afile*/ ctx[81].state) return create_if_block_20;
    		return create_else_block_3;
    	}

    	let current_block_type = select_block_type_3(ctx);
    	let if_block1 = current_block_type(ctx);

    	function select_block_type_4(ctx, dirty) {
    		if (undefined === /*view*/ ctx[3]) return create_if_block_14;
    		if ('saved_delete' === /*afile*/ ctx[81].state) return create_if_block_18;
    		if ('noexist' === /*afile*/ ctx[81].state) return create_if_block_19;
    	}

    	let current_block_type_1 = select_block_type_4(ctx);
    	let if_block2 = current_block_type_1 && current_block_type_1(ctx);
    	let if_block3 = 'simple' === /*theme*/ ctx[1] && create_if_block_13(ctx);
    	let if_block4 = /*afile*/ ctx[81].message && create_if_block_11(ctx);

    	return {
    		c() {
    			li = element("li");
    			if (if_block0) if_block0.c();
    			t0 = space();
    			div2 = element("div");
    			div0 = element("div");
    			if_block1.c();
    			t1 = space();
    			div1 = element("div");
    			if (if_block2) if_block2.c();
    			t2 = space();
    			if (if_block3) if_block3.c();
    			t3 = space();
    			if (if_block4) if_block4.c();
    			t4 = space();
    			attr(div0, "class", "fileinfo");
    			attr(div0, "title", div0_title_value = /*afile*/ ctx[81].src);
    			attr(div1, "class", "control");
    			attr(div2, "class", "info");
    			attr(li, "class", li_class_value = "state-" + /*afile*/ ctx[81].state);
    			toggle_class(li, "afile-hide", /*afile*/ ctx[81].anim_afile_cancel);
    		},
    		m(target, anchor) {
    			insert(target, li, anchor);
    			if (if_block0) if_block0.m(li, null);
    			append(li, t0);
    			append(li, div2);
    			append(div2, div0);
    			if_block1.m(div0, null);
    			append(div2, t1);
    			append(div2, div1);
    			if (if_block2) if_block2.m(div1, null);
    			append(li, t2);
    			if (if_block3) if_block3.m(li, null);
    			append(li, t3);
    			if (if_block4) if_block4.m(li, null);
    			append(li, t4);
    		},
    		p(ctx, dirty) {
    			if ('thumb' === /*theme*/ ctx[1]) {
    				if (if_block0) {
    					if_block0.p(ctx, dirty);
    				} else {
    					if_block0 = create_if_block_23(ctx);
    					if_block0.c();
    					if_block0.m(li, t0);
    				}
    			} else if (if_block0) {
    				if_block0.d(1);
    				if_block0 = null;
    			}

    			if (current_block_type === (current_block_type = select_block_type_3(ctx)) && if_block1) {
    				if_block1.p(ctx, dirty);
    			} else {
    				if_block1.d(1);
    				if_block1 = current_block_type(ctx);

    				if (if_block1) {
    					if_block1.c();
    					if_block1.m(div0, null);
    				}
    			}

    			if (dirty[0] & /*afiles*/ 4096 && div0_title_value !== (div0_title_value = /*afile*/ ctx[81].src)) {
    				attr(div0, "title", div0_title_value);
    			}

    			if (current_block_type_1 === (current_block_type_1 = select_block_type_4(ctx)) && if_block2) {
    				if_block2.p(ctx, dirty);
    			} else {
    				if (if_block2) if_block2.d(1);
    				if_block2 = current_block_type_1 && current_block_type_1(ctx);

    				if (if_block2) {
    					if_block2.c();
    					if_block2.m(div1, null);
    				}
    			}

    			if ('simple' === /*theme*/ ctx[1]) {
    				if (if_block3) {
    					if_block3.p(ctx, dirty);
    				} else {
    					if_block3 = create_if_block_13(ctx);
    					if_block3.c();
    					if_block3.m(li, t3);
    				}
    			} else if (if_block3) {
    				if_block3.d(1);
    				if_block3 = null;
    			}

    			if (/*afile*/ ctx[81].message) {
    				if (if_block4) {
    					if_block4.p(ctx, dirty);
    				} else {
    					if_block4 = create_if_block_11(ctx);
    					if_block4.c();
    					if_block4.m(li, t4);
    				}
    			} else if (if_block4) {
    				if_block4.d(1);
    				if_block4 = null;
    			}

    			if (dirty[0] & /*afiles*/ 4096 && li_class_value !== (li_class_value = "state-" + /*afile*/ ctx[81].state)) {
    				attr(li, "class", li_class_value);
    			}

    			if (dirty[0] & /*afiles, afiles*/ 4096) {
    				toggle_class(li, "afile-hide", /*afile*/ ctx[81].anim_afile_cancel);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(li);
    			if (if_block0) if_block0.d();
    			if_block1.d();

    			if (if_block2) {
    				if_block2.d();
    			}

    			if (if_block3) if_block3.d();
    			if (if_block4) if_block4.d();
    		}
    	};
    }

    // (572:4) {#if 'thumb'===theme}
    function create_if_block_23(ctx) {
    	let div;
    	let show_if;

    	function select_block_type_1(ctx, dirty) {
    		if (dirty[0] & /*afiles*/ 4096) show_if = null;
    		if (show_if == null) show_if = !!['error', 'noexist'].includes(/*afile*/ ctx[81].state);
    		if (show_if) return create_if_block_24;
    		if (/*afile*/ ctx[81].src) return create_if_block_25;
    	}

    	let current_block_type = select_block_type_1(ctx, [-1, -1, -1]);
    	let if_block = current_block_type && current_block_type(ctx);

    	return {
    		c() {
    			div = element("div");
    			if (if_block) if_block.c();
    			attr(div, "class", "thumbnail");
    			toggle_class(div, "stripe", ['uploading', 'cued'].includes(/*afile*/ ctx[81].state));
    			toggle_class(div, "stripe-wait", ['cued'].includes(/*afile*/ ctx[81].state));
    			toggle_class(div, "is_hover", /*afile*/ ctx[81].is_hover);
    			toggle_class(div, "checker-bg-mini", ['temped', 'saved'].includes(/*afile*/ ctx[81].state) && /*afile*/ ctx[81].is_image());
    			toggle_class(div, "white-bg", ['temped', 'saved'].includes(/*afile*/ ctx[81].state) && !/*afile*/ ctx[81].is_image());
    			set_style(div, "width", /*width*/ ctx[5] + 'px', false);
    			set_style(div, "height", /*height*/ ctx[6] + 'px', false);
    			set_style(div, "min-width", /*width*/ ctx[5] + 'px', false);
    			set_style(div, "min-height", /*height*/ ctx[6] + 'px', false);
    		},
    		m(target, anchor) {
    			insert(target, div, anchor);
    			if (if_block) if_block.m(div, null);
    		},
    		p(ctx, dirty) {
    			if (current_block_type === (current_block_type = select_block_type_1(ctx, dirty)) && if_block) {
    				if_block.p(ctx, dirty);
    			} else {
    				if (if_block) if_block.d(1);
    				if_block = current_block_type && current_block_type(ctx);

    				if (if_block) {
    					if_block.c();
    					if_block.m(div, null);
    				}
    			}

    			if (dirty[0] & /*afiles*/ 4096) {
    				toggle_class(div, "stripe", ['uploading', 'cued'].includes(/*afile*/ ctx[81].state));
    			}

    			if (dirty[0] & /*afiles*/ 4096) {
    				toggle_class(div, "stripe-wait", ['cued'].includes(/*afile*/ ctx[81].state));
    			}

    			if (dirty[0] & /*afiles*/ 4096) {
    				toggle_class(div, "is_hover", /*afile*/ ctx[81].is_hover);
    			}

    			if (dirty[0] & /*afiles*/ 4096) {
    				toggle_class(div, "checker-bg-mini", ['temped', 'saved'].includes(/*afile*/ ctx[81].state) && /*afile*/ ctx[81].is_image());
    			}

    			if (dirty[0] & /*afiles*/ 4096) {
    				toggle_class(div, "white-bg", ['temped', 'saved'].includes(/*afile*/ ctx[81].state) && !/*afile*/ ctx[81].is_image());
    			}

    			if (dirty[0] & /*width*/ 32) {
    				set_style(div, "width", /*width*/ ctx[5] + 'px', false);
    			}

    			if (dirty[0] & /*height*/ 64) {
    				set_style(div, "height", /*height*/ ctx[6] + 'px', false);
    			}

    			if (dirty[0] & /*width*/ 32) {
    				set_style(div, "min-width", /*width*/ ctx[5] + 'px', false);
    			}

    			if (dirty[0] & /*height*/ 64) {
    				set_style(div, "min-height", /*height*/ ctx[6] + 'px', false);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(div);

    			if (if_block) {
    				if_block.d();
    			}
    		}
    	};
    }

    // (586:26) 
    function create_if_block_25(ctx) {
    	let a;
    	let show_if;
    	let a_href_value;
    	let a_download_value;
    	let mounted;
    	let dispose;

    	function select_block_type_2(ctx, dirty) {
    		if (dirty[0] & /*afiles*/ 4096) show_if = null;
    		if (show_if == null) show_if = !!/*afile*/ ctx[81].is_image();
    		if (show_if) return create_if_block_26;
    		return create_else_block_4;
    	}

    	let current_block_type = select_block_type_2(ctx, [-1, -1, -1]);
    	let if_block = current_block_type(ctx);

    	function click_handler_1(...args) {
    		return /*click_handler_1*/ ctx[53](/*afile*/ ctx[81], ...args);
    	}

    	function mouseover_handler() {
    		return /*mouseover_handler*/ ctx[54](/*afile*/ ctx[81], /*each_value*/ ctx[82], /*index*/ ctx[83]);
    	}

    	function mouseout_handler() {
    		return /*mouseout_handler*/ ctx[55](/*afile*/ ctx[81], /*each_value*/ ctx[82], /*index*/ ctx[83]);
    	}

    	return {
    		c() {
    			a = element("a");
    			if_block.c();
    			attr(a, "href", a_href_value = /*afile*/ ctx[81].src);

    			attr(a, "download", a_download_value = /*afile*/ ctx[81].is_media()
    			? null
    			: /*show_public_filename*/ ctx[34](/*afile*/ ctx[81]));
    		},
    		m(target, anchor) {
    			insert(target, a, anchor);
    			if_block.m(a, null);

    			if (!mounted) {
    				dispose = [
    					listen(a, "click", click_handler_1),
    					listen(a, "mouseover", mouseover_handler),
    					listen(a, "mouseout", mouseout_handler)
    				];

    				mounted = true;
    			}
    		},
    		p(new_ctx, dirty) {
    			ctx = new_ctx;

    			if (current_block_type === (current_block_type = select_block_type_2(ctx, dirty)) && if_block) {
    				if_block.p(ctx, dirty);
    			} else {
    				if_block.d(1);
    				if_block = current_block_type(ctx);

    				if (if_block) {
    					if_block.c();
    					if_block.m(a, null);
    				}
    			}

    			if (dirty[0] & /*afiles*/ 4096 && a_href_value !== (a_href_value = /*afile*/ ctx[81].src)) {
    				attr(a, "href", a_href_value);
    			}

    			if (dirty[0] & /*afiles*/ 4096 && a_download_value !== (a_download_value = /*afile*/ ctx[81].is_media()
    			? null
    			: /*show_public_filename*/ ctx[34](/*afile*/ ctx[81]))) {
    				attr(a, "download", a_download_value);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(a);
    			if_block.d();
    			mounted = false;
    			run_all(dispose);
    		}
    	};
    }

    // (584:6) {#if ['error','noexist'].includes(afile.state)}
    function create_if_block_24(ctx) {
    	let svg;
    	let use;
    	let use_xlink_href_value;

    	return {
    		c() {
    			svg = svg_element("svg");
    			use = svg_element("use");
    			xlink_attr(use, "xlink:href", use_xlink_href_value = "#" + /*afile*/ ctx[81].get_icon_type());
    		},
    		m(target, anchor) {
    			insert(target, svg, anchor);
    			append(svg, use);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*afiles*/ 4096 && use_xlink_href_value !== (use_xlink_href_value = "#" + /*afile*/ ctx[81].get_icon_type())) {
    				xlink_attr(use, "xlink:href", use_xlink_href_value);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(svg);
    		}
    	};
    }

    // (596:7) {:else}
    function create_else_block_4(ctx) {
    	let html_tag;
    	let raw_value = /*afile*/ ctx[81].show_icon() + "";
    	let html_anchor;

    	return {
    		c() {
    			html_tag = new HtmlTag(false);
    			html_anchor = empty();
    			html_tag.a = html_anchor;
    		},
    		m(target, anchor) {
    			html_tag.m(raw_value, target, anchor);
    			insert(target, html_anchor, anchor);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*afiles*/ 4096 && raw_value !== (raw_value = /*afile*/ ctx[81].show_icon() + "")) html_tag.p(raw_value);
    		},
    		d(detaching) {
    			if (detaching) detach(html_anchor);
    			if (detaching) html_tag.d();
    		}
    	};
    }

    // (594:7) {#if afile.is_image()}
    function create_if_block_26(ctx) {
    	let img;
    	let img_src_value;
    	let img_alt_value;
    	let mounted;
    	let dispose;

    	function load_handler(...args) {
    		return /*load_handler*/ ctx[52](/*afile*/ ctx[81], /*each_value*/ ctx[82], /*index*/ ctx[83], ...args);
    	}

    	return {
    		c() {
    			img = element("img");
    			if (!src_url_equal(img.src, img_src_value = /*afile*/ ctx[81].src)) attr(img, "src", img_src_value);
    			attr(img, "alt", img_alt_value = /*show_public_filename*/ ctx[34](/*afile*/ ctx[81]));
    		},
    		m(target, anchor) {
    			insert(target, img, anchor);

    			if (!mounted) {
    				dispose = listen(img, "load", load_handler);
    				mounted = true;
    			}
    		},
    		p(new_ctx, dirty) {
    			ctx = new_ctx;

    			if (dirty[0] & /*afiles*/ 4096 && !src_url_equal(img.src, img_src_value = /*afile*/ ctx[81].src)) {
    				attr(img, "src", img_src_value);
    			}

    			if (dirty[0] & /*afiles*/ 4096 && img_alt_value !== (img_alt_value = /*show_public_filename*/ ctx[34](/*afile*/ ctx[81]))) {
    				attr(img, "alt", img_alt_value);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(img);
    			mounted = false;
    			dispose();
    		}
    	};
    }

    // (620:6) {:else}
    function create_else_block_3(ctx) {
    	let a;
    	let span1;
    	let html_tag;

    	let raw_value = ('simple' === /*theme*/ ctx[1]
    	? /*afile*/ ctx[81].show_icon()
    	: '') + "";

    	let t0;
    	let span0;
    	let t1_value = /*show_public_filename*/ ctx[34](/*afile*/ ctx[81]) + "";
    	let t1;
    	let t2;
    	let show_if = !isNaN(/*afile*/ ctx[81].size);
    	let if_block = show_if && create_if_block_22(ctx);

    	return {
    		c() {
    			a = element("a");
    			span1 = element("span");
    			html_tag = new HtmlTag(false);
    			t0 = space();
    			span0 = element("span");
    			t1 = text(t1_value);
    			t2 = space();
    			if (if_block) if_block.c();
    			html_tag.a = t0;
    			attr(span1, "class", "filename");
    		},
    		m(target, anchor) {
    			insert(target, a, anchor);
    			append(a, span1);
    			html_tag.m(raw_value, span1);
    			append(span1, t0);
    			append(span1, span0);
    			append(span0, t1);
    			append(a, t2);
    			if (if_block) if_block.m(a, null);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*theme, afiles*/ 4098 && raw_value !== (raw_value = ('simple' === /*theme*/ ctx[1]
    			? /*afile*/ ctx[81].show_icon()
    			: '') + "")) html_tag.p(raw_value);

    			if (dirty[0] & /*afiles*/ 4096 && t1_value !== (t1_value = /*show_public_filename*/ ctx[34](/*afile*/ ctx[81]) + "")) set_data(t1, t1_value);
    			if (dirty[0] & /*afiles*/ 4096) show_if = !isNaN(/*afile*/ ctx[81].size);

    			if (show_if) {
    				if (if_block) {
    					if_block.p(ctx, dirty);
    				} else {
    					if_block = create_if_block_22(ctx);
    					if_block.c();
    					if_block.m(a, null);
    				}
    			} else if (if_block) {
    				if_block.d(1);
    				if_block = null;
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(a);
    			if (if_block) if_block.d();
    		}
    	};
    }

    // (605:6) {#if afile.src && 'noexist'!==afile.state}
    function create_if_block_20(ctx) {
    	let a;
    	let span1;
    	let html_tag;

    	let raw_value = ('simple' === /*theme*/ ctx[1]
    	? /*afile*/ ctx[81].show_icon()
    	: '') + "";

    	let t0;
    	let span0;
    	let t1_value = /*show_public_filename*/ ctx[34](/*afile*/ ctx[81]) + "";
    	let t1;
    	let t2;
    	let show_if = !isNaN(/*afile*/ ctx[81].size);
    	let a_href_value;
    	let a_download_value;
    	let mounted;
    	let dispose;
    	let if_block = show_if && create_if_block_21(ctx);

    	function click_handler_2(...args) {
    		return /*click_handler_2*/ ctx[56](/*afile*/ ctx[81], ...args);
    	}

    	function mouseover_handler_1() {
    		return /*mouseover_handler_1*/ ctx[57](/*afile*/ ctx[81], /*each_value*/ ctx[82], /*index*/ ctx[83]);
    	}

    	function mouseout_handler_1() {
    		return /*mouseout_handler_1*/ ctx[58](/*afile*/ ctx[81], /*each_value*/ ctx[82], /*index*/ ctx[83]);
    	}

    	return {
    		c() {
    			a = element("a");
    			span1 = element("span");
    			html_tag = new HtmlTag(false);
    			t0 = space();
    			span0 = element("span");
    			t1 = text(t1_value);
    			t2 = space();
    			if (if_block) if_block.c();
    			html_tag.a = t0;
    			attr(span1, "class", "filename");
    			attr(a, "href", a_href_value = /*afile*/ ctx[81].src);

    			attr(a, "download", a_download_value = /*afile*/ ctx[81].is_media()
    			? null
    			: /*show_public_filename*/ ctx[34](/*afile*/ ctx[81]));

    			toggle_class(a, "is_hover", /*afile*/ ctx[81].is_hover);
    		},
    		m(target, anchor) {
    			insert(target, a, anchor);
    			append(a, span1);
    			html_tag.m(raw_value, span1);
    			append(span1, t0);
    			append(span1, span0);
    			append(span0, t1);
    			append(a, t2);
    			if (if_block) if_block.m(a, null);

    			if (!mounted) {
    				dispose = [
    					listen(a, "click", click_handler_2),
    					listen(a, "mouseover", mouseover_handler_1),
    					listen(a, "mouseout", mouseout_handler_1)
    				];

    				mounted = true;
    			}
    		},
    		p(new_ctx, dirty) {
    			ctx = new_ctx;

    			if (dirty[0] & /*theme, afiles*/ 4098 && raw_value !== (raw_value = ('simple' === /*theme*/ ctx[1]
    			? /*afile*/ ctx[81].show_icon()
    			: '') + "")) html_tag.p(raw_value);

    			if (dirty[0] & /*afiles*/ 4096 && t1_value !== (t1_value = /*show_public_filename*/ ctx[34](/*afile*/ ctx[81]) + "")) set_data(t1, t1_value);
    			if (dirty[0] & /*afiles*/ 4096) show_if = !isNaN(/*afile*/ ctx[81].size);

    			if (show_if) {
    				if (if_block) {
    					if_block.p(ctx, dirty);
    				} else {
    					if_block = create_if_block_21(ctx);
    					if_block.c();
    					if_block.m(a, null);
    				}
    			} else if (if_block) {
    				if_block.d(1);
    				if_block = null;
    			}

    			if (dirty[0] & /*afiles*/ 4096 && a_href_value !== (a_href_value = /*afile*/ ctx[81].src)) {
    				attr(a, "href", a_href_value);
    			}

    			if (dirty[0] & /*afiles*/ 4096 && a_download_value !== (a_download_value = /*afile*/ ctx[81].is_media()
    			? null
    			: /*show_public_filename*/ ctx[34](/*afile*/ ctx[81]))) {
    				attr(a, "download", a_download_value);
    			}

    			if (dirty[0] & /*afiles*/ 4096) {
    				toggle_class(a, "is_hover", /*afile*/ ctx[81].is_hover);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(a);
    			if (if_block) if_block.d();
    			mounted = false;
    			run_all(dispose);
    		}
    	};
    }

    // (627:7) {#if !isNaN(afile.size)}
    function create_if_block_22(ctx) {
    	let span;
    	let t0;
    	let t1_value = /*afile*/ ctx[81].show_size() + "";
    	let t1;
    	let t2;

    	return {
    		c() {
    			span = element("span");
    			t0 = text("(");
    			t1 = text(t1_value);
    			t2 = text(")");
    			attr(span, "class", "filesize");
    		},
    		m(target, anchor) {
    			insert(target, span, anchor);
    			append(span, t0);
    			append(span, t1);
    			append(span, t2);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*afiles*/ 4096 && t1_value !== (t1_value = /*afile*/ ctx[81].show_size() + "")) set_data(t1, t1_value);
    		},
    		d(detaching) {
    			if (detaching) detach(span);
    		}
    	};
    }

    // (618:7) {#if !isNaN(afile.size)}
    function create_if_block_21(ctx) {
    	let span;
    	let t0;
    	let t1_value = /*afile*/ ctx[81].show_size() + "";
    	let t1;
    	let t2;

    	return {
    		c() {
    			span = element("span");
    			t0 = text("(");
    			t1 = text(t1_value);
    			t2 = text(")");
    			attr(span, "class", "filesize");
    		},
    		m(target, anchor) {
    			insert(target, span, anchor);
    			append(span, t0);
    			append(span, t1);
    			append(span, t2);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*afiles*/ 4096 && t1_value !== (t1_value = /*afile*/ ctx[81].show_size() + "")) set_data(t1, t1_value);
    		},
    		d(detaching) {
    			if (detaching) detach(span);
    		}
    	};
    }

    // (651:40) 
    function create_if_block_19(ctx) {
    	let div;

    	return {
    		c() {
    			div = element("div");
    			div.textContent = "ファイルが存在しません。";
    			attr(div, "class", "noexist");
    		},
    		m(target, anchor) {
    			insert(target, div, anchor);
    		},
    		p: noop,
    		d(detaching) {
    			if (detaching) detach(div);
    		}
    	};
    }

    // (647:45) 
    function create_if_block_18(ctx) {
    	let div;

    	return {
    		c() {
    			div = element("div");
    			div.textContent = "削除します。";
    			attr(div, "class", "delete");
    		},
    		m(target, anchor) {
    			insert(target, div, anchor);
    		},
    		p: noop,
    		d(detaching) {
    			if (detaching) detach(div);
    		}
    	};
    }

    // (632:6) {#if undefined===view}
    function create_if_block_14(ctx) {
    	let t;
    	let show_if;
    	let if_block1_anchor;
    	let if_block0 = undefined !== /*editable*/ ctx[10] && create_if_block_17(ctx);

    	function select_block_type_5(ctx, dirty) {
    		if (dirty[0] & /*afiles*/ 4096) show_if = null;
    		if (show_if == null) show_if = !!['cued', 'uploading', 'temped', 'error'].includes(/*afile*/ ctx[81].state);
    		if (show_if) return create_if_block_15;
    		if ('saved' === /*afile*/ ctx[81].state || 'saved_delete' === /*afile*/ ctx[81].state) return create_if_block_16;
    	}

    	let current_block_type = select_block_type_5(ctx, [-1, -1, -1]);
    	let if_block1 = current_block_type && current_block_type(ctx);

    	return {
    		c() {
    			if (if_block0) if_block0.c();
    			t = space();
    			if (if_block1) if_block1.c();
    			if_block1_anchor = empty();
    		},
    		m(target, anchor) {
    			if (if_block0) if_block0.m(target, anchor);
    			insert(target, t, anchor);
    			if (if_block1) if_block1.m(target, anchor);
    			insert(target, if_block1_anchor, anchor);
    		},
    		p(ctx, dirty) {
    			if (undefined !== /*editable*/ ctx[10]) {
    				if (if_block0) {
    					if_block0.p(ctx, dirty);
    				} else {
    					if_block0 = create_if_block_17(ctx);
    					if_block0.c();
    					if_block0.m(t.parentNode, t);
    				}
    			} else if (if_block0) {
    				if_block0.d(1);
    				if_block0 = null;
    			}

    			if (current_block_type === (current_block_type = select_block_type_5(ctx, dirty)) && if_block1) {
    				if_block1.p(ctx, dirty);
    			} else {
    				if (if_block1) if_block1.d(1);
    				if_block1 = current_block_type && current_block_type(ctx);

    				if (if_block1) {
    					if_block1.c();
    					if_block1.m(if_block1_anchor.parentNode, if_block1_anchor);
    				}
    			}
    		},
    		d(detaching) {
    			if (if_block0) if_block0.d(detaching);
    			if (detaching) detach(t);

    			if (if_block1) {
    				if_block1.d(detaching);
    			}

    			if (detaching) detach(if_block1_anchor);
    		}
    	};
    }

    // (633:7) {#if undefined!==editable}
    function create_if_block_17(ctx) {
    	let div;
    	let mounted;
    	let dispose;

    	function click_handler_3(...args) {
    		return /*click_handler_3*/ ctx[59](/*afile*/ ctx[81], ...args);
    	}

    	return {
    		c() {
    			div = element("div");
    			div.innerHTML = `<svg><use xlink:href="#caution"></use></svg>  <span>編集</span>`;
    			attr(div, "class", "editable");
    		},
    		m(target, anchor) {
    			insert(target, div, anchor);

    			if (!mounted) {
    				dispose = listen(div, "click", click_handler_3);
    				mounted = true;
    			}
    		},
    		p(new_ctx, dirty) {
    			ctx = new_ctx;
    		},
    		d(detaching) {
    			if (detaching) detach(div);
    			mounted = false;
    			dispose();
    		}
    	};
    }

    // (642:71) 
    function create_if_block_16(ctx) {
    	let div;
    	let label;
    	let input;
    	let t0;
    	let span;
    	let mounted;
    	let dispose;

    	function input_change_handler() {
    		/*input_change_handler*/ ctx[61].call(input, /*each_value*/ ctx[82], /*index*/ ctx[83]);
    	}

    	function click_handler_5(...args) {
    		return /*click_handler_5*/ ctx[62](/*afile*/ ctx[81], ...args);
    	}

    	return {
    		c() {
    			div = element("div");
    			label = element("label");
    			input = element("input");
    			t0 = space();
    			span = element("span");
    			span.textContent = "削除";
    			attr(input, "type", "checkbox");
    			attr(div, "class", "delete");
    		},
    		m(target, anchor) {
    			insert(target, div, anchor);
    			append(div, label);
    			append(label, input);
    			input.checked = /*afile*/ ctx[81].checked_delete;
    			append(label, t0);
    			append(label, span);

    			if (!mounted) {
    				dispose = [
    					listen(input, "change", input_change_handler),
    					listen(input, "click", click_handler_5)
    				];

    				mounted = true;
    			}
    		},
    		p(new_ctx, dirty) {
    			ctx = new_ctx;

    			if (dirty[0] & /*afiles*/ 4096) {
    				input.checked = /*afile*/ ctx[81].checked_delete;
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(div);
    			mounted = false;
    			run_all(dispose);
    		}
    	};
    }

    // (638:7) {#if ['cued','uploading','temped','error'].includes(afile.state)}
    function create_if_block_15(ctx) {
    	let div;
    	let mounted;
    	let dispose;

    	function click_handler_4() {
    		return /*click_handler_4*/ ctx[60](/*afile*/ ctx[81]);
    	}

    	return {
    		c() {
    			div = element("div");
    			div.innerHTML = `<svg><use xlink:href="#cross"></use></svg>  <span>取消</span>`;
    			attr(div, "class", "cancel");
    		},
    		m(target, anchor) {
    			insert(target, div, anchor);

    			if (!mounted) {
    				dispose = listen(div, "click", click_handler_4);
    				mounted = true;
    			}
    		},
    		p(new_ctx, dirty) {
    			ctx = new_ctx;
    		},
    		d(detaching) {
    			if (detaching) detach(div);
    			mounted = false;
    			dispose();
    		}
    	};
    }

    // (658:4) {#if 'simple'===theme}
    function create_if_block_13(ctx) {
    	let div;

    	return {
    		c() {
    			div = element("div");
    			attr(div, "class", "loading-bar stripe stripe-mini");
    			toggle_class(div, "loading-bar-hide", /*afile*/ ctx[81].anim_simple_loading_hide);
    			toggle_class(div, "stripe-wait", 'cued' === /*afile*/ ctx[81].state);
    		},
    		m(target, anchor) {
    			insert(target, div, anchor);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*afiles*/ 4096) {
    				toggle_class(div, "loading-bar-hide", /*afile*/ ctx[81].anim_simple_loading_hide);
    			}

    			if (dirty[0] & /*afiles*/ 4096) {
    				toggle_class(div, "stripe-wait", 'cued' === /*afile*/ ctx[81].state);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(div);
    		}
    	};
    }

    // (665:4) {#if afile.message}
    function create_if_block_11(ctx) {
    	let div2;
    	let div1;
    	let div0;
    	let svg;
    	let use;
    	let t0;
    	let t1;
    	let p;
    	let t2_value = /*afile*/ ctx[81].message + "";
    	let t2;
    	let div2_class_value;

    	function select_block_type_6(ctx, dirty) {
    		if ('error' === /*afile*/ ctx[81].state) return create_if_block_12;
    		return create_else_block_2;
    	}

    	let current_block_type = select_block_type_6(ctx);
    	let if_block = current_block_type(ctx);

    	return {
    		c() {
    			div2 = element("div");
    			div1 = element("div");
    			div0 = element("div");
    			svg = svg_element("svg");
    			use = svg_element("use");
    			t0 = space();
    			if_block.c();
    			t1 = space();
    			p = element("p");
    			t2 = text(t2_value);
    			xlink_attr(use, "xlink:href", "#info");
    			attr(div2, "class", div2_class_value = "message message-" + /*afile*/ ctx[81].state);
    		},
    		m(target, anchor) {
    			insert(target, div2, anchor);
    			append(div2, div1);
    			append(div1, div0);
    			append(div0, svg);
    			append(svg, use);
    			append(div0, t0);
    			if_block.m(div0, null);
    			append(div1, t1);
    			append(div1, p);
    			append(p, t2);
    		},
    		p(ctx, dirty) {
    			if (current_block_type !== (current_block_type = select_block_type_6(ctx))) {
    				if_block.d(1);
    				if_block = current_block_type(ctx);

    				if (if_block) {
    					if_block.c();
    					if_block.m(div0, null);
    				}
    			}

    			if (dirty[0] & /*afiles*/ 4096 && t2_value !== (t2_value = /*afile*/ ctx[81].message + "")) set_data(t2, t2_value);

    			if (dirty[0] & /*afiles*/ 4096 && div2_class_value !== (div2_class_value = "message message-" + /*afile*/ ctx[81].state)) {
    				attr(div2, "class", div2_class_value);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(div2);
    			if_block.d();
    		}
    	};
    }

    // (672:7) {:else}
    function create_else_block_2(ctx) {
    	let span;

    	return {
    		c() {
    			span = element("span");
    			span.textContent = "メッセージ";
    		},
    		m(target, anchor) {
    			insert(target, span, anchor);
    		},
    		d(detaching) {
    			if (detaching) detach(span);
    		}
    	};
    }

    // (670:7) {#if 'error'===afile.state}
    function create_if_block_12(ctx) {
    	let span;

    	return {
    		c() {
    			span = element("span");
    			span.textContent = "アップロードエラー";
    		},
    		m(target, anchor) {
    			insert(target, span, anchor);
    		},
    		d(detaching) {
    			if (detaching) detach(span);
    		}
    	};
    }

    // (568:3) {#each afiles as afile, index (afile)}
    function create_each_block(key_1, ctx) {
    	let first;
    	let if_block_anchor;

    	function select_block_type(ctx, dirty) {
    		if (/*afile*/ ctx[81].state) return create_if_block_9;
    		return create_else_block_5;
    	}

    	let current_block_type = select_block_type(ctx);
    	let if_block = current_block_type(ctx);

    	return {
    		key: key_1,
    		first: null,
    		c() {
    			first = empty();
    			if_block.c();
    			if_block_anchor = empty();
    			this.first = first;
    		},
    		m(target, anchor) {
    			insert(target, first, anchor);
    			if_block.m(target, anchor);
    			insert(target, if_block_anchor, anchor);
    		},
    		p(new_ctx, dirty) {
    			ctx = new_ctx;

    			if (current_block_type === (current_block_type = select_block_type(ctx)) && if_block) {
    				if_block.p(ctx, dirty);
    			} else {
    				if_block.d(1);
    				if_block = current_block_type(ctx);

    				if (if_block) {
    					if_block.c();
    					if_block.m(if_block_anchor.parentNode, if_block_anchor);
    				}
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(first);
    			if_block.d(detaching);
    			if (detaching) detach(if_block_anchor);
    		}
    	};
    }

    // (691:2) {#if undefined===view}
    function create_if_block_6(ctx) {
    	let div;
    	let button;
    	let slot;
    	let button_disabled_value;
    	let t1;
    	let t2;
    	let input;
    	let input_accept_value;
    	let input_multiple_value;
    	let mounted;
    	let dispose;
    	let if_block = !/*ap*/ ctx[2] && create_if_block_7(ctx);

    	return {
    		c() {
    			div = element("div");
    			button = element("button");
    			slot = element("slot");
    			slot.textContent = "ファイルを選択";
    			t1 = space();
    			if (if_block) if_block.c();
    			t2 = space();
    			input = element("input");
    			button.disabled = button_disabled_value = !/*ap*/ ctx[2] || undefined === /*multiple*/ ctx[9] && /*counts*/ ctx[13].enabled >= 1 || 0 < /*multiple*/ ctx[9] && /*multiple*/ ctx[9] <= /*counts*/ ctx[13].enabled;
    			attr(input, "type", "file");
    			attr(input, "accept", input_accept_value = /*accept*/ ctx[7] ? /*accept*/ ctx[7] : undefined);
    			input.multiple = input_multiple_value = undefined !== /*multiple*/ ctx[9] && 1 !== Number(/*multiple*/ ctx[9]);
    			attr(div, "class", "button");
    		},
    		m(target, anchor) {
    			insert(target, div, anchor);
    			append(div, button);
    			append(button, slot);
    			append(div, t1);
    			if (if_block) if_block.m(div, null);
    			append(div, t2);
    			append(div, input);
    			/*input_binding*/ ctx[65](input);

    			if (!mounted) {
    				dispose = [
    					listen(button, "click", stop_propagation(/*doSelectClick*/ ctx[26])),
    					listen(input, "change", /*input_change_handler_1*/ ctx[66]),
    					listen(input, "change", /*do_upload*/ ctx[25]),
    					listen(div, "click", /*doSelectOuterClick*/ ctx[27])
    				];

    				mounted = true;
    			}
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*ap, multiple, counts*/ 8708 && button_disabled_value !== (button_disabled_value = !/*ap*/ ctx[2] || undefined === /*multiple*/ ctx[9] && /*counts*/ ctx[13].enabled >= 1 || 0 < /*multiple*/ ctx[9] && /*multiple*/ ctx[9] <= /*counts*/ ctx[13].enabled)) {
    				button.disabled = button_disabled_value;
    			}

    			if (!/*ap*/ ctx[2]) {
    				if (if_block) {
    					if_block.p(ctx, dirty);
    				} else {
    					if_block = create_if_block_7(ctx);
    					if_block.c();
    					if_block.m(div, t2);
    				}
    			} else if (if_block) {
    				if_block.d(1);
    				if_block = null;
    			}

    			if (dirty[0] & /*accept*/ 128 && input_accept_value !== (input_accept_value = /*accept*/ ctx[7] ? /*accept*/ ctx[7] : undefined)) {
    				attr(input, "accept", input_accept_value);
    			}

    			if (dirty[0] & /*multiple*/ 512 && input_multiple_value !== (input_multiple_value = undefined !== /*multiple*/ ctx[9] && 1 !== Number(/*multiple*/ ctx[9]))) {
    				input.multiple = input_multiple_value;
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(div);
    			if (if_block) if_block.d();
    			/*input_binding*/ ctx[65](null);
    			mounted = false;
    			run_all(dispose);
    		}
    	};
    }

    // (701:3) {#if !ap}
    function create_if_block_7(ctx) {
    	let span;
    	let mounted;
    	let dispose;

    	return {
    		c() {
    			span = element("span");
    			span.innerHTML = `<svg><use xlink:href="#caution"></use></svg>`;
    			attr(span, "class", "caution");
    		},
    		m(target, anchor) {
    			insert(target, span, anchor);

    			if (!mounted) {
    				dispose = listen(span, "click", /*click_handler_6*/ ctx[64]);
    				mounted = true;
    			}
    		},
    		p: noop,
    		d(detaching) {
    			if (detaching) detach(span);
    			mounted = false;
    			dispose();
    		}
    	};
    }

    // (717:1) {#if undefined!==debug}
    function create_if_block_5(ctx) {
    	let div;
    	let textarea;
    	let textarea_value_value;
    	let t0;
    	let ul;
    	let li0;
    	let code0;
    	let t1;
    	let span0;
    	let t2_value = /*counts*/ ctx[13].cued + "";
    	let t2;
    	let t3;
    	let li1;
    	let code1;
    	let t4;
    	let span1;
    	let t5_value = /*counts*/ ctx[13].uploading + "";
    	let t5;
    	let t6;
    	let li2;
    	let code2;
    	let t7;
    	let span2;
    	let t8_value = /*counts*/ ctx[13].temped + "";
    	let t8;
    	let t9;
    	let li3;
    	let code3;
    	let t10;
    	let span3;
    	let t11_value = /*counts*/ ctx[13].saved + "";
    	let t11;
    	let t12;
    	let li4;
    	let code4;
    	let t13;
    	let span4;
    	let t14_value = /*counts*/ ctx[13].saved_delete + "";
    	let t14;
    	let t15;
    	let li5;
    	let code5;
    	let t16;
    	let span5;
    	let t17_value = /*counts*/ ctx[13].error + "";
    	let t17;
    	let t18;
    	let li6;
    	let code6;
    	let t19;
    	let span6;
    	let t20_value = /*counts*/ ctx[13].enabled + "";
    	let t20;
    	let t21;
    	let li7;
    	let code7;
    	let t22;
    	let span7;
    	let t23_value = /*counts*/ ctx[13].all + "";
    	let t23;
    	let t24;
    	let li8;
    	let code8;
    	let t25;
    	let span8;
    	let t26_value = sizeLabel(/*total_filesize*/ ctx[16]) + "";
    	let t26;
    	let t27;
    	let small;
    	let t28;
    	let span9;

    	return {
    		c() {
    			div = element("div");
    			textarea = element("textarea");
    			t0 = space();
    			ul = element("ul");
    			li0 = element("li");
    			code0 = element("code");
    			t1 = text("アップ待ち：");
    			span0 = element("span");
    			t2 = text(t2_value);
    			t3 = space();
    			li1 = element("li");
    			code1 = element("code");
    			t4 = text("アップ中：");
    			span1 = element("span");
    			t5 = text(t5_value);
    			t6 = space();
    			li2 = element("li");
    			code2 = element("code");
    			t7 = text("一時保存済み：");
    			span2 = element("span");
    			t8 = text(t8_value);
    			t9 = space();
    			li3 = element("li");
    			code3 = element("code");
    			t10 = text("保存済み：");
    			span3 = element("span");
    			t11 = text(t11_value);
    			t12 = space();
    			li4 = element("li");
    			code4 = element("code");
    			t13 = text("保存済み削除予約：");
    			span4 = element("span");
    			t14 = text(t14_value);
    			t15 = space();
    			li5 = element("li");
    			code5 = element("code");
    			t16 = text("エラー：");
    			span5 = element("span");
    			t17 = text(t17_value);
    			t18 = space();
    			li6 = element("li");
    			code6 = element("code");
    			t19 = text("有効数：");
    			span6 = element("span");
    			t20 = text(t20_value);
    			t21 = space();
    			li7 = element("li");
    			code7 = element("code");
    			t22 = text("アイテム総数：");
    			span7 = element("span");
    			t23 = text(t23_value);
    			t24 = space();
    			li8 = element("li");
    			code8 = element("code");
    			t25 = text("ファイルサイズ合計：");
    			span8 = element("span");
    			t26 = text(t26_value);
    			t27 = space();
    			small = element("small");
    			t28 = text("<kz-file> version ");
    			span9 = element("span");
    			span9.textContent = `${KZ_FILE_VERSION}`;
    			textarea.readOnly = true;
    			textarea.value = textarea_value_value = /*files*/ ctx[0] && /*files*/ ctx[0].replaceAll(/[\r\n\t]/g, '');
    			attr(div, "id", "debug");
    		},
    		m(target, anchor) {
    			insert(target, div, anchor);
    			append(div, textarea);
    			append(div, t0);
    			append(div, ul);
    			append(ul, li0);
    			append(li0, code0);
    			append(code0, t1);
    			append(code0, span0);
    			append(span0, t2);
    			append(ul, t3);
    			append(ul, li1);
    			append(li1, code1);
    			append(code1, t4);
    			append(code1, span1);
    			append(span1, t5);
    			append(ul, t6);
    			append(ul, li2);
    			append(li2, code2);
    			append(code2, t7);
    			append(code2, span2);
    			append(span2, t8);
    			append(ul, t9);
    			append(ul, li3);
    			append(li3, code3);
    			append(code3, t10);
    			append(code3, span3);
    			append(span3, t11);
    			append(ul, t12);
    			append(ul, li4);
    			append(li4, code4);
    			append(code4, t13);
    			append(code4, span4);
    			append(span4, t14);
    			append(ul, t15);
    			append(ul, li5);
    			append(li5, code5);
    			append(code5, t16);
    			append(code5, span5);
    			append(span5, t17);
    			append(ul, t18);
    			append(ul, li6);
    			append(li6, code6);
    			append(code6, t19);
    			append(code6, span6);
    			append(span6, t20);
    			append(ul, t21);
    			append(ul, li7);
    			append(li7, code7);
    			append(code7, t22);
    			append(code7, span7);
    			append(span7, t23);
    			append(ul, t24);
    			append(ul, li8);
    			append(li8, code8);
    			append(code8, t25);
    			append(code8, span8);
    			append(span8, t26);
    			append(div, t27);
    			append(div, small);
    			append(small, t28);
    			append(small, span9);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*files*/ 1 && textarea_value_value !== (textarea_value_value = /*files*/ ctx[0] && /*files*/ ctx[0].replaceAll(/[\r\n\t]/g, ''))) {
    				textarea.value = textarea_value_value;
    			}

    			if (dirty[0] & /*counts*/ 8192 && t2_value !== (t2_value = /*counts*/ ctx[13].cued + "")) set_data(t2, t2_value);
    			if (dirty[0] & /*counts*/ 8192 && t5_value !== (t5_value = /*counts*/ ctx[13].uploading + "")) set_data(t5, t5_value);
    			if (dirty[0] & /*counts*/ 8192 && t8_value !== (t8_value = /*counts*/ ctx[13].temped + "")) set_data(t8, t8_value);
    			if (dirty[0] & /*counts*/ 8192 && t11_value !== (t11_value = /*counts*/ ctx[13].saved + "")) set_data(t11, t11_value);
    			if (dirty[0] & /*counts*/ 8192 && t14_value !== (t14_value = /*counts*/ ctx[13].saved_delete + "")) set_data(t14, t14_value);
    			if (dirty[0] & /*counts*/ 8192 && t17_value !== (t17_value = /*counts*/ ctx[13].error + "")) set_data(t17, t17_value);
    			if (dirty[0] & /*counts*/ 8192 && t20_value !== (t20_value = /*counts*/ ctx[13].enabled + "")) set_data(t20, t20_value);
    			if (dirty[0] & /*counts*/ 8192 && t23_value !== (t23_value = /*counts*/ ctx[13].all + "")) set_data(t23, t23_value);
    			if (dirty[0] & /*total_filesize*/ 65536 && t26_value !== (t26_value = sizeLabel(/*total_filesize*/ ctx[16]) + "")) set_data(t26, t26_value);
    		},
    		d(detaching) {
    			if (detaching) detach(div);
    		}
    	};
    }

    // (769:5) {:else}
    function create_else_block_1(ctx) {
    	let div;

    	return {
    		c() {
    			div = element("div");
    			div.textContent = "No data exists...";
    			attr(div, "class", "error");
    		},
    		m(target, anchor) {
    			insert(target, div, anchor);
    		},
    		p: noop,
    		d(detaching) {
    			if (detaching) detach(div);
    		}
    	};
    }

    // (745:5) {#if modal_afile}
    function create_if_block(ctx) {
    	let previous_key = /*modal_afile*/ ctx[22].src;
    	let key_block_anchor;
    	let key_block = create_key_block(ctx);

    	return {
    		c() {
    			key_block.c();
    			key_block_anchor = empty();
    		},
    		m(target, anchor) {
    			key_block.m(target, anchor);
    			insert(target, key_block_anchor, anchor);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*modal_afile*/ 4194304 && safe_not_equal(previous_key, previous_key = /*modal_afile*/ ctx[22].src)) {
    				key_block.d(1);
    				key_block = create_key_block(ctx);
    				key_block.c();
    				key_block.m(key_block_anchor.parentNode, key_block_anchor);
    			} else {
    				key_block.p(ctx, dirty);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(key_block_anchor);
    			key_block.d(detaching);
    		}
    	};
    }

    // (754:6) {:else}
    function create_else_block(ctx) {
    	let p;
    	let t0;
    	let br;
    	let t1;
    	let t2_value = /*modal_afile*/ ctx[22].src + "";
    	let t2;

    	return {
    		c() {
    			p = element("p");
    			t0 = text("未対応のファイルタイプです");
    			br = element("br");
    			t1 = space();
    			t2 = text(t2_value);
    			attr(p, "class", "unsupported");
    		},
    		m(target, anchor) {
    			insert(target, p, anchor);
    			append(p, t0);
    			append(p, br);
    			append(p, t1);
    			append(p, t2);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*modal_afile*/ 4194304 && t2_value !== (t2_value = /*modal_afile*/ ctx[22].src + "")) set_data(t2, t2_value);
    		},
    		d(detaching) {
    			if (detaching) detach(p);
    		}
    	};
    }

    // (752:39) 
    function create_if_block_4(ctx) {
    	let audio;
    	let audio_src_value;

    	return {
    		c() {
    			audio = element("audio");
    			audio.controls = true;
    			if (!src_url_equal(audio.src, audio_src_value = /*modal_afile*/ ctx[22].src)) attr(audio, "src", audio_src_value);
    		},
    		m(target, anchor) {
    			insert(target, audio, anchor);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*modal_afile*/ 4194304 && !src_url_equal(audio.src, audio_src_value = /*modal_afile*/ ctx[22].src)) {
    				attr(audio, "src", audio_src_value);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(audio);
    		}
    	};
    }

    // (749:39) 
    function create_if_block_3(ctx) {
    	let video;
    	let video_src_value;

    	return {
    		c() {
    			video = element("video");
    			video.controls = true;
    			if (!src_url_equal(video.src, video_src_value = /*modal_afile*/ ctx[22].src)) attr(video, "src", video_src_value);
    		},
    		m(target, anchor) {
    			insert(target, video, anchor);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*modal_afile*/ 4194304 && !src_url_equal(video.src, video_src_value = /*modal_afile*/ ctx[22].src)) {
    				attr(video, "src", video_src_value);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(video);
    		}
    	};
    }

    // (747:6) {#if modal_afile.is_image()}
    function create_if_block_2(ctx) {
    	let img;
    	let img_src_value;

    	return {
    		c() {
    			img = element("img");
    			if (!src_url_equal(img.src, img_src_value = /*modal_afile*/ ctx[22].src)) attr(img, "src", img_src_value);
    			attr(img, "alt", "*");
    		},
    		m(target, anchor) {
    			insert(target, img, anchor);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*modal_afile*/ 4194304 && !src_url_equal(img.src, img_src_value = /*modal_afile*/ ctx[22].src)) {
    				attr(img, "src", img_src_value);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(img);
    		}
    	};
    }

    // (760:6) {#if modal_afile.src}
    function create_if_block_1(ctx) {
    	let div;
    	let a;
    	let svg;
    	let use;
    	let t0;
    	let span;
    	let t1_value = /*show_public_filename*/ ctx[34](/*modal_afile*/ ctx[22]) + "";
    	let t1;
    	let a_href_value;
    	let a_download_value;

    	return {
    		c() {
    			div = element("div");
    			a = element("a");
    			svg = svg_element("svg");
    			use = svg_element("use");
    			t0 = space();
    			span = element("span");
    			t1 = text(t1_value);
    			xlink_attr(use, "xlink:href", "#downfile");
    			attr(a, "href", a_href_value = /*modal_afile*/ ctx[22].src);
    			attr(a, "download", a_download_value = /*show_public_filename*/ ctx[34](/*modal_afile*/ ctx[22]));
    			attr(div, "id", "download");
    		},
    		m(target, anchor) {
    			insert(target, div, anchor);
    			append(div, a);
    			append(a, svg);
    			append(svg, use);
    			append(a, t0);
    			append(a, span);
    			append(span, t1);
    		},
    		p(ctx, dirty) {
    			if (dirty[0] & /*modal_afile*/ 4194304 && t1_value !== (t1_value = /*show_public_filename*/ ctx[34](/*modal_afile*/ ctx[22]) + "")) set_data(t1, t1_value);

    			if (dirty[0] & /*modal_afile*/ 4194304 && a_href_value !== (a_href_value = /*modal_afile*/ ctx[22].src)) {
    				attr(a, "href", a_href_value);
    			}

    			if (dirty[0] & /*modal_afile*/ 4194304 && a_download_value !== (a_download_value = /*show_public_filename*/ ctx[34](/*modal_afile*/ ctx[22]))) {
    				attr(a, "download", a_download_value);
    			}
    		},
    		d(detaching) {
    			if (detaching) detach(div);
    		}
    	};
    }

    // (746:5) {#key modal_afile.src}
    function create_key_block(ctx) {
    	let show_if;
    	let show_if_1;
    	let show_if_2;
    	let t;
    	let if_block1_anchor;

    	function select_block_type_8(ctx, dirty) {
    		if (dirty[0] & /*modal_afile*/ 4194304) show_if = null;
    		if (dirty[0] & /*modal_afile*/ 4194304) show_if_1 = null;
    		if (dirty[0] & /*modal_afile*/ 4194304) show_if_2 = null;
    		if (show_if == null) show_if = !!/*modal_afile*/ ctx[22].is_image();
    		if (show_if) return create_if_block_2;
    		if (show_if_1 == null) show_if_1 = !!/*modal_afile*/ ctx[22].is_video();
    		if (show_if_1) return create_if_block_3;
    		if (show_if_2 == null) show_if_2 = !!/*modal_afile*/ ctx[22].is_audio();
    		if (show_if_2) return create_if_block_4;
    		return create_else_block;
    	}

    	let current_block_type = select_block_type_8(ctx, [-1, -1, -1]);
    	let if_block0 = current_block_type(ctx);
    	let if_block1 = /*modal_afile*/ ctx[22].src && create_if_block_1(ctx);

    	return {
    		c() {
    			if_block0.c();
    			t = space();
    			if (if_block1) if_block1.c();
    			if_block1_anchor = empty();
    		},
    		m(target, anchor) {
    			if_block0.m(target, anchor);
    			insert(target, t, anchor);
    			if (if_block1) if_block1.m(target, anchor);
    			insert(target, if_block1_anchor, anchor);
    		},
    		p(ctx, dirty) {
    			if (current_block_type === (current_block_type = select_block_type_8(ctx, dirty)) && if_block0) {
    				if_block0.p(ctx, dirty);
    			} else {
    				if_block0.d(1);
    				if_block0 = current_block_type(ctx);

    				if (if_block0) {
    					if_block0.c();
    					if_block0.m(t.parentNode, t);
    				}
    			}

    			if (/*modal_afile*/ ctx[22].src) {
    				if (if_block1) {
    					if_block1.p(ctx, dirty);
    				} else {
    					if_block1 = create_if_block_1(ctx);
    					if_block1.c();
    					if_block1.m(if_block1_anchor.parentNode, if_block1_anchor);
    				}
    			} else if (if_block1) {
    				if_block1.d(1);
    				if_block1 = null;
    			}
    		},
    		d(detaching) {
    			if_block0.d(detaching);
    			if (detaching) detach(t);
    			if (if_block1) if_block1.d(detaching);
    			if (detaching) detach(if_block1_anchor);
    		}
    	};
    }

    function create_fragment(ctx) {
    	let wheel_action;
    	let t0;
    	let t1;
    	let div5;
    	let div0;
    	let t2;
    	let div0_class_value;
    	let t3;
    	let t4;
    	let div4;
    	let div3;
    	let div2;
    	let button;
    	let t5;
    	let div1;
    	let t6;
    	let svg1;
    	let symbol0;
    	let path0;
    	let symbol1;
    	let path1;
    	let symbol2;
    	let path2;
    	let symbol3;
    	let path3;
    	let symbol4;
    	let path4;
    	let symbol5;
    	let path5;
    	let symbol6;
    	let path6;
    	let symbol7;
    	let path7;
    	let symbol8;
    	let path8;
    	let symbol9;
    	let path9;
    	let symbol10;
    	let path10;
    	let symbol11;
    	let path11;
    	let symbol12;
    	let path12;
    	let mounted;
    	let dispose;
    	let if_block0 = /*cssfile*/ ctx[11] && create_if_block_27(ctx);
    	let if_block1 = /*afiles*/ ctx[12] && /*afiles*/ ctx[12].length && create_if_block_8(ctx);
    	let if_block2 = undefined === /*view*/ ctx[3] && create_if_block_6(ctx);
    	let if_block3 = undefined !== /*debug*/ ctx[4] && create_if_block_5(ctx);

    	function select_block_type_7(ctx, dirty) {
    		if (/*modal_afile*/ ctx[22]) return create_if_block;
    		return create_else_block_1;
    	}

    	let current_block_type = select_block_type_7(ctx);
    	let if_block4 = current_block_type(ctx);

    	return {
    		c() {
    			t0 = space();
    			if (if_block0) if_block0.c();
    			t1 = space();
    			div5 = element("div");
    			div0 = element("div");
    			if (if_block1) if_block1.c();
    			t2 = space();
    			if (if_block2) if_block2.c();
    			t3 = space();
    			if (if_block3) if_block3.c();
    			t4 = space();
    			div4 = element("div");
    			div3 = element("div");
    			div2 = element("div");
    			button = element("button");
    			button.innerHTML = `<svg><use xlink:href="#cross"></use></svg>`;
    			t5 = space();
    			div1 = element("div");
    			if_block4.c();
    			t6 = space();
    			svg1 = svg_element("svg");
    			symbol0 = svg_element("symbol");
    			path0 = svg_element("path");
    			symbol1 = svg_element("symbol");
    			path1 = svg_element("path");
    			symbol2 = svg_element("symbol");
    			path2 = svg_element("path");
    			symbol3 = svg_element("symbol");
    			path3 = svg_element("path");
    			symbol4 = svg_element("symbol");
    			path4 = svg_element("path");
    			symbol5 = svg_element("symbol");
    			path5 = svg_element("path");
    			symbol6 = svg_element("symbol");
    			path6 = svg_element("path");
    			symbol7 = svg_element("symbol");
    			path7 = svg_element("path");
    			symbol8 = svg_element("symbol");
    			path8 = svg_element("path");
    			symbol9 = svg_element("symbol");
    			path9 = svg_element("path");
    			symbol10 = svg_element("symbol");
    			path10 = svg_element("path");
    			symbol11 = svg_element("symbol");
    			path11 = svg_element("path");
    			symbol12 = svg_element("symbol");
    			path12 = svg_element("path");
    			this.c = noop;
    			attr(div0, "class", div0_class_value = 'theme-' + /*theme*/ ctx[1]);
    			toggle_class(div0, "drag-over", /*is_dragging*/ ctx[19]);
    			toggle_class(div0, "view", undefined !== /*view*/ ctx[3]);
    			attr(button, "class", "close");
    			attr(div1, "id", "item");
    			toggle_class(div1, "checker-bg", /*modal_afile*/ ctx[22] && /*modal_afile*/ ctx[22].is_image());
    			attr(div2, "class", "modal-content");
    			attr(div3, "class", "modal-bg");
    			attr(div4, "id", "modal");
    			toggle_class(div4, "modal-show", /*is_modal*/ ctx[18]);
    			attr(div5, "id", "kz-file-block");
    			attr(div5, "class", /*addclass*/ ctx[8]);
    			attr(path0, "d", SVG_SYMBOL_SAME_STRING_M64 + ' 0zM111 257.1l26.8 89.2 31.6-90.3c3.4-9.6 12.5-16.1 22.7-16.1s19.3 6.4 22.7 16.1l31.6 90.3L273 257.1c3.8-12.7 17.2-19.9 29.9-16.1s19.9 17.2 16.1 29.9l-48 160c-3 10-12.1 16.9-22.4 17.1s-19.8-6.2-23.2-16.1L192 336.6l-33.3 95.3c-3.4 9.8-12.8 16.3-23.2 16.1s-19.5-7.1-22.4-17.1l-48-160c-3.8-12.7 3.4-26.1 16.1-29.9s26.1 3.4 29.9 16.1z');
    			attr(symbol0, "id", "word");
    			attr(symbol0, "viewBox", "0 0 384 512");
    			attr(path1, "d", SVG_SYMBOL_SAME_STRING_M64 + ' 0zM155.7 250.2L192 302.1l36.3-51.9c7.6-10.9 22.6-13.5 33.4-5.9s13.5 22.6 5.9 33.4L221.3 344l46.4 66.2c7.6 10.9 5 25.8-5.9 33.4s-25.8 5-33.4-5.9L192 385.8l-36.3 51.9c-7.6 10.9-22.6 13.5-33.4 5.9s-13.5-22.6-5.9-33.4L162.7 344l-46.4-66.2c-7.6-10.9-5-25.8 5.9-33.4s25.8-5 33.4 5.9z');
    			attr(symbol1, "id", "excel");
    			attr(symbol1, "viewBox", "0 0 384 512");
    			attr(path2, "d", SVG_SYMBOL_SAME_STRING_M64 + ' 0zM136 240h68c42 0 76 34 76 76s-34 76-76 76H160v32c0 13.3-10.7 24-24 24s-24-10.7-24-24V368 264c0-13.3 10.7-24 24-24zm68 104c15.5 0 28-12.5 28-28s-12.5-28-28-28H160v56h44z');
    			attr(symbol2, "id", "powerpoint");
    			attr(symbol2, "viewBox", "0 0 384 512");
    			attr(path3, "d", SVG_SYMBOL_SAME_STRING_M64 + ' 0zM64 224H88c30.9 0 56 25.1 56 56s-25.1 56-56 56H80v32c0 8.8-7.2 16-16 16s-16-7.2-16-16V320 240c0-8.8 7.2-16 16-16zm24 80c13.3 0 24-10.7 24-24s-10.7-24-24-24H80v48h8zm72-64c0-8.8 7.2-16 16-16h24c26.5 0 48 21.5 48 48v64c0 26.5-21.5 48-48 48H176c-8.8 0-16-7.2-16-16V240zm32 112h8c8.8 0 16-7.2 16-16V272c0-8.8-7.2-16-16-16h-8v96zm96-128h48c8.8 0 16 7.2 16 16s-7.2 16-16 16H304v32h32c8.8 0 16 7.2 16 16s-7.2 16-16 16H304v48c0 8.8-7.2 16-16 16s-16-7.2-16-16V304 240c0-8.8 7.2-16 16-16z');
    			attr(symbol3, "id", "pdf");
    			attr(symbol3, "viewBox", "0 0 384 512");
    			attr(path4, "d", SVG_SYMBOL_SAME_STRING_M64 + ' 0zM96 48c0-8.8 7.2-16 16-16h32c8.8 0 16 7.2 16 16s-7.2 16-16 16H112c-8.8 0-16-7.2-16-16zm0 64c0-8.8 7.2-16 16-16h32c8.8 0 16 7.2 16 16s-7.2 16-16 16H112c-8.8 0-16-7.2-16-16zm0 64c0-8.8 7.2-16 16-16h32c8.8 0 16 7.2 16 16s-7.2 16-16 16H112c-8.8 0-16-7.2-16-16zm-6.3 71.8c3.7-14 16.4-23.8 30.9-23.8h14.8c14.5 0 27.2 9.7 30.9 23.8l23.5 88.2c1.4 5.4 2.1 10.9 2.1 16.4c0 35.2-28.8 63.7-64 63.7s-64-28.5-64-63.7c0-5.5 .7-11.1 2.1-16.4l23.5-88.2zM112 336c-8.8 0-16 7.2-16 16s7.2 16 16 16h32c8.8 0 16-7.2 16-16s-7.2-16-16-16H112z');
    			attr(symbol4, "id", "archive");
    			attr(symbol4, "viewBox", "0 0 384 512");
    			attr(path5, "d", SVG_SYMBOL_SAME_STRING_M64 + ' 0zM128 256c0 17.7-14.3 32-32 32s-32-14.3-32-32s14.3-32 32-32s32 14.3 32 32zm88 32c5.3 0 10.2 2.6 13.2 6.9l88 128c3.4 4.9 3.7 11.3 1 16.5s-8.2 8.6-14.2 8.6H216 176 128 80c-5.8 0-11.1-3.1-13.9-8.1s-2.8-11.2 .2-16.1l48-80c2.9-4.8 8.1-7.8 13.7-7.8s10.8 2.9 13.7 7.8l12.8 21.4 48.3-70.2c3-4.3 7.9-6.9 13.2-6.9z');
    			attr(symbol5, "id", "image");
    			attr(symbol5, "viewBox", "0 0 384 512");
    			attr(path6, "d", SVG_SYMBOL_SAME_STRING_M64 + ' 0zM64 288c0-17.7 14.3-32 32-32h96c17.7 0 32 14.3 32 32v96c0 17.7-14.3 32-32 32H96c-17.7 0-32-14.3-32-32V288zM300.9 397.9L256 368V304l44.9-29.9c2-1.3 4.4-2.1 6.8-2.1c6.8 0 12.3 5.5 12.3 12.3V387.7c0 6.8-5.5 12.3-12.3 12.3c-2.4 0-4.8-.7-6.8-2.1z');
    			attr(symbol6, "id", "video");
    			attr(symbol6, "viewBox", "0 0 384 512");
    			attr(path7, "d", SVG_SYMBOL_SAME_STRING_M64 + ' 0zm2 226.3c37.1 22.4 62 63.1 62 109.7s-24.9 87.3-62 109.7c-7.6 4.6-17.4 2.1-22-5.4s-2.1-17.4 5.4-22C269.4 401.5 288 370.9 288 336s-18.6-65.5-46.5-82.3c-7.6-4.6-10-14.4-5.4-22s14.4-10 22-5.4zm-91.9 30.9c6 2.5 9.9 8.3 9.9 14.8V400c0 6.5-3.9 12.3-9.9 14.8s-12.9 1.1-17.4-3.5L113.4 376H80c-8.8 0-16-7.2-16-16V312c0-8.8 7.2-16 16-16h33.4l35.3-35.3c4.6-4.6 11.5-5.9 17.4-3.5zm51 34.9c6.6-5.9 16.7-5.3 22.6 1.3C249.8 304.6 256 319.6 256 336s-6.2 31.4-16.3 42.7c-5.9 6.6-16 7.1-22.6 1.3s-7.1-16-1.3-22.6c5.1-5.7 8.1-13.1 8.1-21.3s-3.1-15.7-8.1-21.3c-5.9-6.6-5.3-16.7 1.3-22.6z');
    			attr(symbol7, "id", "audio");
    			attr(symbol7, "viewBox", "0 0 384 512");
    			attr(path8, "d", SVG_SYMBOL_SAME_STRING_M64 + ' 0zM112 256H272c8.8 0 16 7.2 16 16s-7.2 16-16 16H112c-8.8 0-16-7.2-16-16s7.2-16 16-16zm0 64H272c8.8 0 16 7.2 16 16s-7.2 16-16 16H112c-8.8 0-16-7.2-16-16s7.2-16 16-16zm0 64H272c8.8 0 16 7.2 16 16s-7.2 16-16 16H112c-8.8 0-16-7.2-16-16s7.2-16 16-16z');
    			attr(symbol8, "id", "other");
    			attr(symbol8, "viewBox", "0 0 384 512");
    			attr(path9, "d", SVG_SYMBOL_SAME_STRING_M64 + ' 0zM216 232V334.1l31-31c9.4-9.4 24.6-9.4 33.9 0s9.4 24.6 0 33.9l-72 72c-9.4 9.4-24.6 9.4-33.9 0l-72-72c-9.4-9.4-9.4-24.6 0-33.9s24.6-9.4 33.9 0l31 31V232c0-13.3 10.7-24 24-24s24 10.7 24 24z');
    			attr(symbol9, "id", "downfile");
    			attr(symbol9, "viewBox", "0 0 384 512");
    			attr(path10, "d", "M256 32c14.2 0 27.3 7.5 34.5 19.8l216 368c7.3 12.4 7.3 27.7 .2 40.1S486.3 480 472 480H40c-14.3 0-27.6-7.7-34.7-20.1s-7-27.8 .2-40.1l216-368C228.7 39.5 241.8 32 256 32zm0 128c-13.3 0-24 10.7-24 24V296c0 13.3 10.7 24 24 24s24-10.7 24-24V184c0-13.3-10.7-24-24-24zm32 224c0-17.7-14.3-32-32-32s-32 14.3-32 32s14.3 32 32 32s32-14.3 32-32z");
    			attr(symbol10, "id", "caution");
    			attr(symbol10, "viewBox", "0 0 512 512");
    			attr(path11, "d", "M310.6 150.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0L160 210.7 54.6 105.4c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3L114.7 256 9.4 361.4c-12.5 12.5-12.5 32.8 0 45.3s32.8 12.5 45.3 0L160 301.3 265.4 406.6c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L205.3 256 310.6 150.6z");
    			attr(symbol11, "id", "cross");
    			attr(symbol11, "viewBox", "0 0 320 512");
    			attr(path12, "d", "M256 512c141.4 0 256-114.6 256-256S397.4 0 256 0S0 114.6 0 256S114.6 512 256 512zM216 336h24V272H216c-13.3 0-24-10.7-24-24s10.7-24 24-24h48c13.3 0 24 10.7 24 24v88h8c13.3 0 24 10.7 24 24s-10.7 24-24 24H216c-13.3 0-24-10.7-24-24s10.7-24 24-24zm40-144c-17.7 0-32-14.3-32-32s14.3-32 32-32s32 14.3 32 32s-14.3 32-32 32z");
    			attr(symbol12, "id", "info");
    			attr(symbol12, "viewBox", "0 0 512 512");
    			attr(svg1, "xmlns", "http://www.w3.org/2000/svg");
    			set_style(svg1, "display", "none");
    		},
    		m(target, anchor) {
    			insert(target, t0, anchor);
    			if (if_block0) if_block0.m(target, anchor);
    			insert(target, t1, anchor);
    			insert(target, div5, anchor);
    			append(div5, div0);
    			if (if_block1) if_block1.m(div0, null);
    			append(div0, t2);
    			if (if_block2) if_block2.m(div0, null);
    			/*div0_binding*/ ctx[67](div0);
    			append(div5, t3);
    			if (if_block3) if_block3.m(div5, null);
    			append(div5, t4);
    			append(div5, div4);
    			append(div4, div3);
    			append(div3, div2);
    			append(div2, button);
    			append(div2, t5);
    			append(div2, div1);
    			if_block4.m(div1, null);
    			insert(target, t6, anchor);
    			insert(target, svg1, anchor);
    			append(svg1, symbol0);
    			append(symbol0, path0);
    			append(svg1, symbol1);
    			append(symbol1, path1);
    			append(svg1, symbol2);
    			append(symbol2, path2);
    			append(svg1, symbol3);
    			append(symbol3, path3);
    			append(svg1, symbol4);
    			append(symbol4, path4);
    			append(svg1, symbol5);
    			append(symbol5, path5);
    			append(svg1, symbol6);
    			append(symbol6, path6);
    			append(svg1, symbol7);
    			append(symbol7, path7);
    			append(svg1, symbol8);
    			append(symbol8, path8);
    			append(svg1, symbol9);
    			append(symbol9, path9);
    			append(svg1, symbol10);
    			append(symbol10, path10);
    			append(svg1, symbol11);
    			append(symbol11, path11);
    			append(svg1, symbol12);
    			append(symbol12, path12);

    			if (!mounted) {
    				dispose = [
    					action_destroyer(wheel_action = wheel.call(null, window, { scrollable: /*scrollable*/ ctx[24] })),
    					listen(document_1.body, "keydown", /*keydown*/ ctx[33]),
    					listen(div0, "dragenter", stop_propagation(prevent_default(/*dragenter_handler*/ ctx[68]))),
    					listen(div0, "dragover", stop_propagation(prevent_default(/*dragover_handler*/ ctx[69]))),
    					listen(div0, "dragleave", stop_propagation(prevent_default(/*dragleave_handler*/ ctx[70]))),
    					listen(div0, "drop", stop_propagation(prevent_default(/*drop_handler*/ ctx[71]))),
    					listen(div0, "dragstart", /*dragstart_handler*/ ctx[72]),
    					listen(div0, "dragend", /*dragend_handler*/ ctx[73]),
    					listen(button, "click", /*modalClose*/ ctx[30]),
    					listen(div2, "click", stop_propagation(/*click_handler*/ ctx[51])),
    					listen(div3, "click", /*modalClose*/ ctx[30])
    				];

    				mounted = true;
    			}
    		},
    		p(ctx, dirty) {
    			if (wheel_action && is_function(wheel_action.update) && dirty[0] & /*scrollable*/ 16777216) wheel_action.update.call(null, { scrollable: /*scrollable*/ ctx[24] });

    			if (/*cssfile*/ ctx[11]) {
    				if (if_block0) {
    					if_block0.p(ctx, dirty);
    				} else {
    					if_block0 = create_if_block_27(ctx);
    					if_block0.c();
    					if_block0.m(t1.parentNode, t1);
    				}
    			} else if (if_block0) {
    				if_block0.d(1);
    				if_block0 = null;
    			}

    			if (/*afiles*/ ctx[12] && /*afiles*/ ctx[12].length) {
    				if (if_block1) {
    					if_block1.p(ctx, dirty);
    				} else {
    					if_block1 = create_if_block_8(ctx);
    					if_block1.c();
    					if_block1.m(div0, t2);
    				}
    			} else if (if_block1) {
    				if_block1.d(1);
    				if_block1 = null;
    			}

    			if (undefined === /*view*/ ctx[3]) {
    				if (if_block2) {
    					if_block2.p(ctx, dirty);
    				} else {
    					if_block2 = create_if_block_6(ctx);
    					if_block2.c();
    					if_block2.m(div0, null);
    				}
    			} else if (if_block2) {
    				if_block2.d(1);
    				if_block2 = null;
    			}

    			if (dirty[0] & /*theme*/ 2 && div0_class_value !== (div0_class_value = 'theme-' + /*theme*/ ctx[1])) {
    				attr(div0, "class", div0_class_value);
    			}

    			if (dirty[0] & /*theme, is_dragging*/ 524290) {
    				toggle_class(div0, "drag-over", /*is_dragging*/ ctx[19]);
    			}

    			if (dirty[0] & /*theme, view*/ 10) {
    				toggle_class(div0, "view", undefined !== /*view*/ ctx[3]);
    			}

    			if (undefined !== /*debug*/ ctx[4]) {
    				if (if_block3) {
    					if_block3.p(ctx, dirty);
    				} else {
    					if_block3 = create_if_block_5(ctx);
    					if_block3.c();
    					if_block3.m(div5, t4);
    				}
    			} else if (if_block3) {
    				if_block3.d(1);
    				if_block3 = null;
    			}

    			if (current_block_type === (current_block_type = select_block_type_7(ctx)) && if_block4) {
    				if_block4.p(ctx, dirty);
    			} else {
    				if_block4.d(1);
    				if_block4 = current_block_type(ctx);

    				if (if_block4) {
    					if_block4.c();
    					if_block4.m(div1, null);
    				}
    			}

    			if (dirty[0] & /*modal_afile*/ 4194304) {
    				toggle_class(div1, "checker-bg", /*modal_afile*/ ctx[22] && /*modal_afile*/ ctx[22].is_image());
    			}

    			if (dirty[0] & /*is_modal*/ 262144) {
    				toggle_class(div4, "modal-show", /*is_modal*/ ctx[18]);
    			}

    			if (dirty[0] & /*addclass*/ 256) {
    				attr(div5, "class", /*addclass*/ ctx[8]);
    			}
    		},
    		i: noop,
    		o: noop,
    		d(detaching) {
    			if (detaching) detach(t0);
    			if (if_block0) if_block0.d(detaching);
    			if (detaching) detach(t1);
    			if (detaching) detach(div5);
    			if (if_block1) if_block1.d();
    			if (if_block2) if_block2.d();
    			/*div0_binding*/ ctx[67](null);
    			if (if_block3) if_block3.d();
    			if_block4.d();
    			if (detaching) detach(t6);
    			if (detaching) detach(svg1);
    			mounted = false;
    			run_all(dispose);
    		}
    	};
    }

    const KZ_FILE_VERSION = '0.1.11';

    /**
     * 内部変数定義
     * ---------------------------------------------------------------------------------------------
     */
    const SVG_SYMBOL_SAME_STRING_M64 = 'M64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V160H256c-17.7 0-32-14.3-32-32V0H64zM256 0V128H384L256';

    function wheel(node, options) {
    	let { scrollable } = options;

    	const handler = e => {
    		if (!scrollable) e.preventDefault();
    	};

    	node.addEventListener('wheel', handler, { passive: false });

    	return {
    		update(options) {
    			scrollable = options.scrollable;
    		},
    		destroy() {
    			node.removeEventListener('wheel', handler, { passive: false });
    		}
    	};
    }

    /**
     * maxsize属性, maxtotal属性, minsize属性, mintotal属性 で設定した値をバイト値に変換。
     * ex. <kz-file maxsize="10MB">
     * ex. if(MAX < toByte(maxsize)) ... 10*1024*1024バイト
     * ---------------------------------------------------------------------------------------------
     */
    function toByte(size) {
    	let byte;
    	let matches;
    	if (matches = size.match(/^(\d+)b$/i)) byte = parseInt(matches[1]) * 1024 ** 0; else if (matches = size.match(/^(\d+)kb$/i)) byte = parseInt(matches[1]) * 1024 ** 1; else if (matches = size.match(/^(\d+)(?:mb)?$/i)) byte = parseInt(matches[1]) * 1024 ** 2; else if (matches = size.match(/^(\d+)gb$/i)) byte = parseInt(matches[1]) * 1024 ** 3; // 単位なしの場合はMBとして
    	return byte;
    }

    /**
     * ファイル名から拡張子を返す（ドットは除外）
     * ---------------------------------------------------------------------------------------------
     */
    function get_ext(filename) {
    	const matches = filename.match(/([^\.]+)$/);
    	return matches ? matches[1] : false;
    }

    function instance($$self, $$props, $$invalidate) {
    	let { theme = 'simple' } = $$props;
    	let { files = '[]' } = $$props;
    	let { name = '' } = $$props;
    	let { fixfilenamebase = '' } = $$props;
    	let { ap = '' } = $$props;
    	let { view = undefined } = $$props;
    	let { debug = undefined } = $$props;
    	let { width = '80' } = $$props;
    	let { height = '50' } = $$props;
    	let { accept = '' } = $$props;
    	let { addclass = '' } = $$props;
    	let { multiple = undefined } = $$props;
    	let { editable = undefined } = $$props;
    	let { parallels = 3 } = $$props;
    	let { cssfile = '' } = $$props;
    	let { maxsize = '' } = $$props;
    	let { maxtotal = '' } = $$props;
    	let { minsize = '' } = $$props;
    	let { onselect = null } = $$props;
    	let { onerror = null } = $$props;
    	let { beforeupload = null } = $$props;
    	let { afterupload = null } = $$props;
    	let { beforecancel = null } = $$props;
    	let { aftercancel = null } = $$props;
    	let { onchange = null } = $$props;
    	let inputfiles; // bind <input>'s FileList
    	let inputfile_element; // bind <input>'s element
    	let afiles;
    	let total_filesize;
    	let my_kz_file; // <kz-file>要素本体
    	let content; // ShadowRoot直下のdivタグ
    	let hidden; // ShdowRoot外のデータ連帯用
    	let is_modal = false;
    	let is_dragging = false;
    	let is_dragging_flag = false;
    	let is_dragging_afile = false;
    	let modal_afile;
    	let afile_ul; // LI要素のスライドアップのための高さ取り専用変数
    	let upload_started = false;
    	let maxnum;
    	let counts;

    	/**
     * マウント時に実行
     * ---------------------------------------------------------------------------------------------
    */
    	onMount(() => {
    		// ホスト要素を探しておく
    		document.querySelectorAll('kz-file').forEach(tag => {
    			if (tag.shadowRoot && tag.shadowRoot.contains(content)) $$invalidate(49, my_kz_file = tag);
    		});

    		// ホスト要素の次の位置にデータ連帯用 hidden 配置
    		if (name) {
    			$$invalidate(50, hidden = document.createElement('input'));
    			$$invalidate(50, hidden.type = 'hidden', hidden);
    			$$invalidate(50, hidden.name = name, hidden);
    			$$invalidate(50, hidden.value = files, hidden);
    			if (my_kz_file.nextSibling) my_kz_file.nextSibling.remove();
    			my_kz_file.parentNode.insertBefore(hidden, my_kz_file.nextSibling);
    		}

    		// files属性にセットされたJSON文字列からAfile配列をセット
    		$$invalidate(12, afiles = []);

    		files && JSON.parse(files).forEach(file => {
    			afiles.push(new Afile(file));
    		});
    	});

    	// フック関数ベース
    	const do_hook = (func, afile) => {
    		if (!func) return;

    		setTimeout(
    			() => {
    				Function('"use strict"; return (host, counts, afiles, afile, hidden)=>{' + func + '}')()(my_kz_file, counts, afiles, afile, hidden);
    			},
    			0
    		);
    	};

    	/**
     * アップロード関数定義
     * ---------------------------------------------------------------------------------------------
     */
    	async function do_upload(event) {
    		// ファイルリスト用意
    		let ifiles = event.dataTransfer
    		? Array.from(event.dataTransfer.files)
    		: Array.from(inputfiles); // D&D時
    		// 通常選択時

    		if (!ifiles.length) return;
    		if (undefined === multiple && ifiles.length > 1) ifiles.splice(1); // 単数なのにD&Dで複数ファイルがドロップされた場合は最初の１個のみに。
    		$$invalidate(15, inputfile_element.value = null, inputfile_element);

    		// 選択したファイルデータをリストに一括で追加する
    		ifiles.forEach(inputfile => {
    			const afile = new Afile({
    					state: 'cued',
    					filename: fixfilenamebase
    					? fixfilenamebase + '.' + get_ext(inputfile.name)
    					: inputfile.name,
    					size: inputfile.size,
    					inputfile
    				});

    			afiles.push(afile);
    		});

    		((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));

    		// アップロードが既に始まっていたら何もしない（既に走ってる処理に任せる）
    		if (upload_started) return;

    		upload_started = true;

    		// 実際のアップロード処理
    		function afile_upload(afile, uploader_id) {
    			return new Promise(result => {
    					// アップロード中にする
    					afile.state = 'uploading';

    					((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));

    					// フォームデータ用意して１つずつ送信
    					const form = new FormData();

    					form.append('transfile', afile.inputfile);

    					fetch(ap, {
    						method: 'POST',
    						cache: 'no-cache',
    						body: form
    					}).then(response => {
    						if (404 === response.status) throw new Error(response.statusText + ' at ' + response.url);
    						return response.json();
    					}).then(data => {
    						if ('success' === data.result) {
    							setTimeout(
    								() => {
    									afile.src = ap + (ap.match(/\?/) ? '&' : '?') + 'temped=' + data.file.temped_name + '.' + data.file.ext;
    									afile.temped_name = data.file.temped_name;
    									if (data.file.width) afile.width = data.file.width;
    									if (data.file.height) afile.height = data.file.height;
    									if (data.file.aspect) afile.aspect = data.file.aspect;
    									if (data.file.size) afile.size = data.file.size;
    									if (data.file.before_size) afile.before_size = data.file.before_size;
    									afile.state = 'temped';
    									((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    									do_hook(onchange, null);
    									result(true);
    								},
    								'simple' === theme ? 100 : 0
    							);
    						} else if ('failed' === data.result) {
    							setTimeout(
    								() => {
    									afile.message = data.error.ja;
    									afile.state = 'error';
    									((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    									result(true);
    								},
    								'simple' === theme ? 100 : 0
    							);
    						}

    						afile.anim_simple_loading_hide = true; // 100msのローディングバー消しアニメーション
    						((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    					}).catch(error => {
    						afile.state = 'error';
    						afile.message = '通信エラーが発生しました：' + error;
    						((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    						do_hook(onerror, afile); // フック実行：onerror
    					});
    				});
    		}

    		// アップロード処理を実行する関数を定義（Promise）
    		const uploader = async uploader_id => new Promise(async resolve => {
    				// キューされたファイルが１以上あれば１つづつアップ開始
    				while (afiles.filter(afile => 'cued' === afile.state).length) {
    					const afile = afiles.filter(afile => 'cued' === afile.state)[0];

    					// 制限数に達していたらエラーメッセージをセット
    					if (0 < maxnum && maxnum < counts.saved + counts.temped + 1) {
    						afile.state = 'error';
    						afile.message = `アップロードできるファイルは ${maxnum} 個までです。`;
    						((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    						do_hook(onerror, afile); // フック実行：onerror
    						continue;
    					}

    					// １ファイル容量制限チェック（最大）
    					if (maxsize && afile.size > toByte(maxsize)) {
    						afile.state = 'error';
    						afile.message = `アップロードできる１ファイルの容量は ${maxsize.match(/^\d+$/) ? maxsize + 'MB' : maxsize} までです。`;
    						((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    						do_hook(onerror, afile); // フック実行：onerror
    						continue;
    					}

    					// 全ファイルの総計容量制限チェック（最大）
    					if (maxtotal && total_filesize + afile.size > toByte(maxtotal)) {
    						afile.state = 'error';
    						afile.message = `アップロードできる総容量は ${maxtotal.match(/^\d+$/) ? maxtotal + 'MB' : maxtotal} までです。`;
    						((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    						do_hook(onerror, afile); // フック実行：onerror
    						continue;
    					}

    					// １ファイル容量制限チェック（最小）
    					if (minsize && afile.size < toByte(minsize)) {
    						afile.state = 'error';
    						afile.message = `アップロードできる１ファイルの容量は ${minsize.match(/^\d+$/) ? minsize + 'MB' : minsize} 以上です。`;
    						((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    						do_hook(onerror, afile); // フック実行：onerror
    						continue;
    					}

    					// アップロード処理
    					await afile_upload(afile);

    					// PHP側でエラー出てたらフック
    					if ('error' === afile.state) do_hook(onerror, afile); // フック実行：onerror

    					// 再度、制限数に達していたらエラーメッセージをセット＋一時ファイルの削除
    					if (0 < multiple && multiple < counts.temped + counts.saved) {
    						deleteTemped(afile.temped_name);
    						afile.src = '';
    						afile.state = 'error';
    						afile.message = `アップロードできるファイルは ${multiple} 個までです。`;
    						((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    						do_hook(onerror, afile); // フック実行：onerror
    						continue;
    					}

    					// 再度、全ファイルの総計容量制限チェック（最大）＋一時ファイルの削除
    					if (maxtotal && total_filesize > toByte(maxtotal)) {
    						deleteTemped(afile.temped_name);
    						afile.src = '';
    						afile.state = 'error';
    						afile.message = `アップロードできる総容量は ${maxtotal.match(/^\d+$/) ? maxtotal + 'MB' : maxtotal} までです。`;
    						((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    						do_hook(onerror, afile); // フック実行：onerror
    						continue;
    					}
    				}

    				resolve(true);
    			});

    		// フック実行：beforeupload
    		await tick();

    		do_hook(beforeupload, null);

    		// 指定数のアップローダーたちを起動する（同時実行アップロード数）
    		const uploaders = [];

    		for (let i = 0; i < parallels; i++) {
    			uploaders.push(uploader());
    		}

    		// 並列実行開始
    		await Promise.all(uploaders);

    		// 完了
    		upload_started = false;

    		// フック実行：afterupload
    		if (afterupload) {
    			// 全ての処理を wait するはずだが、なぜか最後のアップロード処理が完全に表示がおわる前に走ってしまうのでちょいおくらせ。
    			setTimeout(
    				() => {
    					do_hook(afterupload, null);
    					do_hook(onchange, null);
    				},
    				100
    			);
    		}
    	}

    	/**
     * 「ファイルを選択」ボタンクリック時処理
     * ---------------------------------------------------------------------------------------------
     */
    	function doSelectClick(event) {
    		// フック実行：onselect
    		if (onselect) Function('"use strict"; return host=>{' + onselect + '}')()(my_kz_file);

    		// ファイル選択ダイアログ起動
    		inputfile_element.click();
    	}

    	// 「ファイルを選択」ボタンが disabled でもクリック時に実行したいので外側のBOXをクリック時に実行
    	function doSelectOuterClick(event) {
    		// エラーのものはここで消す
    		doCancel(afiles.filter(afile => 'error' === afile.state));
    	}

    	/**
     * ファイルリンクのクリック時処理
     * ---------------------------------------------------------------------------------------------
     */
    	function doClick(event, afile) {
    		if ('noexist' === afile.state) {
    			event.stopPropagation();
    			event.preventDefault();
    			return;
    		}

    		if (afile.is_media()) showModal(event, afile);
    	}

    	/**
     * 「削除」チェックボックスクリック時
     * ---------------------------------------------------------------------------------------------
     */
    	function clickDelete(event, afile) {
    		// 最大数が設定されていない場合は特に何もしない
    		if (!maxnum) return;

    		// 削除チェックを外す際に、最大数に達してしまう場合はチェックを外せないように。
    		if ('saved_delete' === afile.state) {
    			if (counts.enabled + 1 > maxnum) {
    				alert('削除チェックを外すには、先に不要なファイルを取り消す必要があります。' + (1 !== maxnum ? `\n（最大アップロード数 ${maxnum} を超えてしまうため）` : ''));
    				event.preventDefault();
    			}
    		}
    	}

    	/**
     * モーダルビュー開く
     * ---------------------------------------------------------------------------------------------
     */
    	function showModal(event, afile) {
    		event.preventDefault();
    		$$invalidate(22, modal_afile = afile);
    		$$invalidate(18, is_modal = true);
    		$$invalidate(24, scrollable = false);
    	}

    	/**
     * モーダルビュー閉じ
     * ---------------------------------------------------------------------------------------------
     */
    	function modalClose() {
    		$$invalidate(18, is_modal = false);
    		$$invalidate(24, scrollable = true);
    	}

    	/**
     * afile から対象の li 要素を取得する関数
     * ---------------------------------------------------------------------------------------------
     */
    	async function afile_to_li(afile) {
    		await tick();
    		const index = afiles.indexOf(afile);
    		if (undefined === index) return false;
    		return afile_ul.querySelector('li:nth-child(' + (index + 1) + ')');
    	}

    	/**
     * 取り消し処理
     * ---------------------------------------------------------------------------------------------
     */
    	function doCancel(cancel_afiles) {
    		// 配列ではない場合はここで配列にしておく
    		if (!Array.isArray(cancel_afiles)) cancel_afiles = [cancel_afiles];

    		if (!cancel_afiles.length) return;

    		// 削除する要素を回す
    		cancel_afiles.forEach(async afile => {
    			// 一時ファイルの削除は先に走らせておく
    			deleteTemped(afile.temped_name);

    			// 該当のLIの高さを取得して style 属性で設定する。
    			const afile_li = await afile_to_li(afile);

    			if (afile_li) afile_li.setAttribute('style', 'height:' + String(afile_li.offsetHeight) + 'px');
    		});

    		// タイムアウトゼロ ↓ にて ↑ が適用された後に処理を進める（でないと、スライドアップ時にカックンとなる）
    		setTimeout(
    			() => {
    				// 削除する要素を回してキャンセルアニメーション用CSSクラスを有効にするスイッチ
    				if (Array.isArray(cancel_afiles)) {
    					cancel_afiles.forEach(afile => {
    						afile.anim_afile_cancel = true;
    						((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    					});
    				}

    				// フック実行：beforecancel
    				do_hook(beforecancel, null);

    				// キャンセルアニメが0.2秒あるので、その後にリストから除去されるようにタイムアウト設定
    				setTimeout(
    					() => {
    						if (Array.isArray(cancel_afiles)) {
    							cancel_afiles.forEach(async afile => {
    								const index = afiles.indexOf(afile);
    								if (undefined !== index) afiles.splice(index, 1);
    							}); // afiles = afiles
    							// await tick();
    						}

    						// 表示更新
    						((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));

    						// フック実行：aftercancel
    						do_hook(aftercancel, null);

    						do_hook(onchange, null);
    					},
    					200
    				);
    			},
    			0
    		);
    	}

    	/**
     * アップロード済みファイルをサーバ側から削除
     * ---------------------------------------------------------------------------------------------
     */
    	function deleteTemped(temped_name) {
    		if (temped_name) {
    			fetch(ap, {
    				method: 'DELETE',
    				headers: { 'Content-Type': 'application/json' },
    				body: JSON.stringify({ temped_files: [temped_name] })
    			}).then(response => response.json()).then(data => {
    				
    			}); // console.log(data)
    		}
    	}

    	/**
     * 編集機能実行
     * ---------------------------------------------------------------------------------------------
     */
    	function doEditor(afile) {
    		// カスタム関数を実行
    		if (editable) {
    			do_hook(editable, afile); // フック用関数だけど文字列で書かれた関数を実行するのに流用する。
    		}
    	}

    	/**
     * ウィンドウをスクロールさせないようにする関数
     * 参考：https://stackoverflow.com/questions/60031642/how-to-add-parameters-to-a-window-event-mouse-wheel-in-svelte
     * ---------------------------------------------------------------------------------------------
     */
    	let scrollable = true;

    	/**
     * キー入力時処理
     * ---------------------------------------------------------------------------------------------
     */
    	function keydown(e) {
    		'Escape' === e.key && modalClose();
    	}

    	/**
     * 表示用ファイル名（ダウンロードファイル名）を返す。fixfilenamebase 属性が指定されていればそれを利用したい。
     * ---------------------------------------------------------------------------------------------
     */
    	function show_public_filename(afile) {
    		return fixfilenamebase
    		? fixfilenamebase + '.' + get_ext(afile.show_filename())
    		: afile.show_filename();
    	}

    	async function reload() {
    		await tick();
    		$$invalidate(12, afiles = []);

    		if (files) {
    			JSON.parse(files).forEach(file => {
    				afiles.push(new Afile(file));
    			});
    		}
    	}

    	function click_handler(event) {
    		bubble.call(this, $$self, event);
    	}

    	const load_handler = (afile, each_value, index, e) => $$invalidate(12, each_value[index].image_loaded = true, afiles);

    	const click_handler_1 = (afile, e) => {
    		doClick(e, afile);
    	};

    	const mouseover_handler = (afile, each_value, index) => {
    		$$invalidate(12, each_value[index].is_hover = true, afiles);
    	};

    	const mouseout_handler = (afile, each_value, index) => {
    		$$invalidate(12, each_value[index].is_hover = false, afiles);
    	};

    	const click_handler_2 = (afile, e) => {
    		doClick(e, afile);
    	};

    	const mouseover_handler_1 = (afile, each_value, index) => {
    		$$invalidate(12, each_value[index].is_hover = true, afiles);
    	};

    	const mouseout_handler_1 = (afile, each_value, index) => {
    		$$invalidate(12, each_value[index].is_hover = false, afiles);
    	};

    	const click_handler_3 = (afile, e) => doEditor(afile);
    	const click_handler_4 = afile => doCancel(afile);

    	function input_change_handler(each_value, index) {
    		each_value[index].checked_delete = this.checked;
    		((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    	}

    	const click_handler_5 = (afile, e) => {
    		clickDelete(e, afile);
    	};

    	function ul_binding($$value) {
    		binding_callbacks[$$value ? 'unshift' : 'push'](() => {
    			afile_ul = $$value;
    			$$invalidate(23, afile_ul);
    		});
    	}

    	const click_handler_6 = e => alert('ap 属性が指定されていないためファイルをアップロードできません。');

    	function input_binding($$value) {
    		binding_callbacks[$$value ? 'unshift' : 'push'](() => {
    			inputfile_element = $$value;
    			$$invalidate(15, inputfile_element);
    		});
    	}

    	function input_change_handler_1() {
    		inputfiles = this.files;
    		$$invalidate(14, inputfiles);
    	}

    	function div0_binding($$value) {
    		binding_callbacks[$$value ? 'unshift' : 'push'](() => {
    			content = $$value;
    			$$invalidate(17, content);
    		});
    	}

    	const dragenter_handler = e => {
    		if (undefined === view && !is_dragging_afile) {
    			$$invalidate(20, is_dragging_flag = true);
    		}
    	};

    	const dragover_handler = e => {
    		if (undefined === view && !is_dragging_afile) {
    			$$invalidate(20, is_dragging_flag = false);
    			$$invalidate(19, is_dragging = true);
    		}
    	};

    	const dragleave_handler = e => {
    		if (undefined === view && !is_dragging_afile) {
    			if (is_dragging_flag) {
    				$$invalidate(20, is_dragging_flag = false);
    			} else {
    				$$invalidate(19, is_dragging = false);
    			}
    		}
    	};

    	const drop_handler = e => {
    		if (undefined === view && !is_dragging_afile) {
    			$$invalidate(19, is_dragging = false);
    			do_upload(e);
    		}
    	};

    	const dragstart_handler = e => {
    		if (undefined === view) {
    			$$invalidate(21, is_dragging_afile = true);
    		}
    	};

    	const dragend_handler = e => {
    		if (undefined === view) {
    			$$invalidate(21, is_dragging_afile = false);
    		}
    	};

    	$$self.$$set = $$props => {
    		if ('theme' in $$props) $$invalidate(1, theme = $$props.theme);
    		if ('files' in $$props) $$invalidate(0, files = $$props.files);
    		if ('name' in $$props) $$invalidate(35, name = $$props.name);
    		if ('fixfilenamebase' in $$props) $$invalidate(36, fixfilenamebase = $$props.fixfilenamebase);
    		if ('ap' in $$props) $$invalidate(2, ap = $$props.ap);
    		if ('view' in $$props) $$invalidate(3, view = $$props.view);
    		if ('debug' in $$props) $$invalidate(4, debug = $$props.debug);
    		if ('width' in $$props) $$invalidate(5, width = $$props.width);
    		if ('height' in $$props) $$invalidate(6, height = $$props.height);
    		if ('accept' in $$props) $$invalidate(7, accept = $$props.accept);
    		if ('addclass' in $$props) $$invalidate(8, addclass = $$props.addclass);
    		if ('multiple' in $$props) $$invalidate(9, multiple = $$props.multiple);
    		if ('editable' in $$props) $$invalidate(10, editable = $$props.editable);
    		if ('parallels' in $$props) $$invalidate(37, parallels = $$props.parallels);
    		if ('cssfile' in $$props) $$invalidate(11, cssfile = $$props.cssfile);
    		if ('maxsize' in $$props) $$invalidate(38, maxsize = $$props.maxsize);
    		if ('maxtotal' in $$props) $$invalidate(39, maxtotal = $$props.maxtotal);
    		if ('minsize' in $$props) $$invalidate(40, minsize = $$props.minsize);
    		if ('onselect' in $$props) $$invalidate(41, onselect = $$props.onselect);
    		if ('onerror' in $$props) $$invalidate(42, onerror = $$props.onerror);
    		if ('beforeupload' in $$props) $$invalidate(43, beforeupload = $$props.beforeupload);
    		if ('afterupload' in $$props) $$invalidate(44, afterupload = $$props.afterupload);
    		if ('beforecancel' in $$props) $$invalidate(45, beforecancel = $$props.beforecancel);
    		if ('aftercancel' in $$props) $$invalidate(46, aftercancel = $$props.aftercancel);
    		if ('onchange' in $$props) $$invalidate(47, onchange = $$props.onchange);
    	};

    	$$self.$$.update = () => {
    		if ($$self.$$.dirty[0] & /*afiles, counts*/ 12288 | $$self.$$.dirty[1] & /*onchange, my_kz_file*/ 327680) {
    			{
    				// afilesのstateごとのカウント、及び削除ボタンチェック状態による state=saved_delete の更新
    				$$invalidate(13, counts = {
    					all: 0,
    					cued: 0,
    					uploading: 0,
    					temped: 0,
    					saved: 0,
    					saved_delete: 0,
    					error: 0,
    					enabled: 0
    				});

    				if (afiles) afiles.forEach(afile => {
    					// 削除チェックによる saved ↔ saved_delete の state 更新
    					if (['saved', 'saved_delete'].includes(afile.state)) {
    						afile.state = afile.checked_delete ? 'saved_delete' : 'saved';
    						((($$invalidate(12, afiles), $$invalidate(47, onchange)), $$invalidate(13, counts)), $$invalidate(49, my_kz_file));
    						do_hook(onchange, null);
    					}

    					// 各種 state カウント
    					$$invalidate(13, counts[afile.state]++, counts);

    					if ('error' !== afile.state && 'saved_delete' !== afile.state) $$invalidate(13, counts.enabled++, counts);
    					$$invalidate(13, counts.all++, counts);
    				});

    				if (my_kz_file) {
    					Object.keys(counts).forEach(key => {
    						my_kz_file.setAttribute('count-' + key, String(counts[key]));
    					});
    				}
    			}
    		}

    		if ($$self.$$.dirty[0] & /*afiles*/ 4096) {
    			/**
     * リアクティブ定義
     * ---------------------------------------------------------------------------------------------
     */
    			$$invalidate(0, files = JSON.stringify(afiles));
    		}

    		if ($$self.$$.dirty[0] & /*files*/ 1 | $$self.$$.dirty[1] & /*hidden*/ 524288) {
    			if (hidden) $$invalidate(50, hidden.value = files, hidden);
    		}

    		if ($$self.$$.dirty[0] & /*multiple*/ 512) {
    			maxnum = undefined === multiple
    			? 1
    			: multiple > 0 ? Number(multiple) : null; // multiple指定がなければ最大数は１。数が指定されていればその数が最大数に。値なしの multiple 属性のみなら無制限の nullに。
    		}

    		if ($$self.$$.dirty[0] & /*afiles*/ 4096) {
    			$$invalidate(16, total_filesize = afiles
    			? afiles.filter(afile => ['temped', 'saved'].includes(afile.state)).reduce(
    					(total, afile) => {
    						return total + afile.size;
    					},
    					0
    				)
    			: 0);
    		}

    		if ($$self.$$.dirty[0] & /*afiles*/ 4096) {
    			afiles
    			? afiles.filter(afile => ['cued', 'uploading', 'temped', 'saved'].includes(afile.state)).reduce(
    					(total, afile) => {
    						return total + afile.size;
    					},
    					0
    				)
    			: 0;
    		}
    	};

    	return [
    		files,
    		theme,
    		ap,
    		view,
    		debug,
    		width,
    		height,
    		accept,
    		addclass,
    		multiple,
    		editable,
    		cssfile,
    		afiles,
    		counts,
    		inputfiles,
    		inputfile_element,
    		total_filesize,
    		content,
    		is_modal,
    		is_dragging,
    		is_dragging_flag,
    		is_dragging_afile,
    		modal_afile,
    		afile_ul,
    		scrollable,
    		do_upload,
    		doSelectClick,
    		doSelectOuterClick,
    		doClick,
    		clickDelete,
    		modalClose,
    		doCancel,
    		doEditor,
    		keydown,
    		show_public_filename,
    		name,
    		fixfilenamebase,
    		parallels,
    		maxsize,
    		maxtotal,
    		minsize,
    		onselect,
    		onerror,
    		beforeupload,
    		afterupload,
    		beforecancel,
    		aftercancel,
    		onchange,
    		reload,
    		my_kz_file,
    		hidden,
    		click_handler,
    		load_handler,
    		click_handler_1,
    		mouseover_handler,
    		mouseout_handler,
    		click_handler_2,
    		mouseover_handler_1,
    		mouseout_handler_1,
    		click_handler_3,
    		click_handler_4,
    		input_change_handler,
    		click_handler_5,
    		ul_binding,
    		click_handler_6,
    		input_binding,
    		input_change_handler_1,
    		div0_binding,
    		dragenter_handler,
    		dragover_handler,
    		dragleave_handler,
    		drop_handler,
    		dragstart_handler,
    		dragend_handler
    	];
    }

    class Kz_file extends SvelteElement {
    	constructor(options) {
    		super();
    		this.shadowRoot.innerHTML = `<style>.stripe{background:linear-gradient(-45deg, #ccc 25%, #eee 25%, #eee 50%, #ccc 50%, #ccc 75%, #eee 75%, #eee);background-size:30px 30px;animation:anime_stripe 0.5s infinite linear}.stripe-mini{background-size:10px 10px;animation:anime_stripe 1s infinite linear}.stripe-wait{animation:none}@keyframes anime_stripe{0%{background-position-x:0}100%{background-position-x:30px}}:host *{box-sizing:border-box}:host>#kz-file-block>div{position:relative}:host>#kz-file-block>div>ul{list-style:none;margin:0;padding:0}:host>#kz-file-block>div>ul>li{display:flex;align-items:center;gap:0 10px;padding:2px 2px 14px 2px;margin-bottom:10px;border-bottom:solid 1px #ddd;overflow:hidden;transition:all 0.2s 0s ease}:host>#kz-file-block>div>ul>li>.thumbnail{transition:filter 0.1s 0s ease;outline:2px solid #a3a3a3;border-radius:3px;overflow:hidden}:host>#kz-file-block>div>ul>li>.thumbnail>a{width:100%;height:100%;display:flex;justify-content:center;align-items:center}:host>#kz-file-block>div>ul>li>.thumbnail>a>img{width:100%;height:100%;object-fit:cover}:host>#kz-file-block>div>ul>li>.thumbnail>a svg{width:75%;height:75%}:host>#kz-file-block>div>ul>li>.thumbnail.is_hover{filter:brightness(1.2)}:host>#kz-file-block>div>ul>li>.info>.fileinfo{color:#a3a3a3;font-size:0.9rem;font-weight:bold;vertical-align:text-bottom;word-break:break-all}:host>#kz-file-block>div>ul>li>.info>.fileinfo svg{fill:#a3a3a3}:host>#kz-file-block>div>ul>li>.info>.fileinfo a.is_hover{filter:brightness(1.2)}:host>#kz-file-block>div>ul>li>.info>.fileinfo .filesize{font-weight:normal;font-size:0.75em}:host>#kz-file-block>div>ul>li>.info>.control{font-size:0.9rem;vertical-align:text-bottom;display:flex;gap:0 25px}:host>#kz-file-block>div>ul>li>.info>.control>div svg{width:16px;height:16px}:host>#kz-file-block>div>ul>li>.info>.control>div.cancel{color:#555}:host>#kz-file-block>div>ul>li>.info>.control>div.cancel svg{fill:#555}:host>#kz-file-block>div>ul>li>.info>.control>div.cancel:hover{color:#EB5757;text-decoration:underline}:host>#kz-file-block>div>ul>li>.info>.control>div.cancel:hover svg{fill:#EB5757}:host>#kz-file-block>div>ul>li>.info>.control>div.cancel{cursor:pointer;display:inline-block;white-space:nowrap}:host>#kz-file-block>div>ul>li>.info>.control>div.cancel svg,:host>#kz-file-block>div>ul>li>.info>.control>div.cancel span{vertical-align:middle}:host>#kz-file-block>div>ul>li>.info>.control>div.delete{white-space:nowrap}:host>#kz-file-block>div>ul>li>.info>.control>div.delete label{cursor:pointer}:host>#kz-file-block>div>ul>li>.info>.control>div.delete label:hover{text-decoration:underline;color:#EB5757}:host>#kz-file-block>div>ul>li>.message{flex-basis:100%;background-color:rgb(223, 230, 236);margin-top:5px;padding:10px;font-size:12px}:host>#kz-file-block>div>ul>li>.message>div{padding:0 10px 0 8px;border-left:3px solid rgb(25, 77, 121);color:rgb(25, 77, 121)}:host>#kz-file-block>div>ul>li>.message>div>div{font-size:14px;margin:0;padding:0;font-weight:bold}:host>#kz-file-block>div>ul>li>.message>div>div>svg{width:20px;height:20px;fill:rgb(25, 77, 121);vertical-align:middle}:host>#kz-file-block>div>ul>li>.message>div>div>span{vertical-align:middle}:host>#kz-file-block>div>ul>li>.message>div>p{margin:5px 0 0 0;padding:0}:host>#kz-file-block>div>ul>li.state-temped>.thumbnail{outline-color:#F2994A}:host>#kz-file-block>div>ul>li.state-temped>.thumbnail>a svg{fill:#F2994A}:host>#kz-file-block>div>ul>li.state-temped>.info>.fileinfo a{color:#F2994A}:host>#kz-file-block>div>ul>li.state-temped>.info>.fileinfo a svg{fill:#F2994A}:host>#kz-file-block>div>ul>li.state-saved>.thumbnail,:host>#kz-file-block>div>ul>li.state-saved_delete>.thumbnail{outline-color:#2F80ED}:host>#kz-file-block>div>ul>li.state-saved>.thumbnail>a svg,:host>#kz-file-block>div>ul>li.state-saved_delete>.thumbnail>a svg{fill:#2F80ED}:host>#kz-file-block>div>ul>li.state-saved>.info>.fileinfo a,:host>#kz-file-block>div>ul>li.state-saved_delete>.info>.fileinfo a{color:#2F80ED}:host>#kz-file-block>div>ul>li.state-saved>.info>.fileinfo a svg,:host>#kz-file-block>div>ul>li.state-saved_delete>.info>.fileinfo a svg{fill:#2F80ED}:host>#kz-file-block>div>ul>li.state-saved_delete>.thumbnail{outline-color:#a3a3a3}:host>#kz-file-block>div>ul>li.state-saved_delete>.thumbnail a img{filter:grayscale(100%) opacity(0.5)}:host>#kz-file-block>div>ul>li.state-saved_delete>.thumbnail a svg{fill:#a3a3a3}:host>#kz-file-block>div>ul>li.state-saved_delete>.info>.fileinfo a{color:#a3a3a3;text-decoration:underline line-through}:host>#kz-file-block>div>ul>li.state-saved_delete>.info>.fileinfo a svg{fill:#a3a3a3}:host>#kz-file-block>div>ul>li.state-saved_delete>.info>.control>.delete{color:#EB5757;font-weight:bold}:host>#kz-file-block>div>ul>li.state-error,:host>#kz-file-block>div>ul>li.state-noexist{flex-wrap:wrap}:host>#kz-file-block>div>ul>li.state-error>.thumbnail,:host>#kz-file-block>div>ul>li.state-noexist>.thumbnail{display:flex;justify-content:center;align-items:center;outline-color:#EB5757;background:#fff}:host>#kz-file-block>div>ul>li.state-error>.thumbnail>svg,:host>#kz-file-block>div>ul>li.state-noexist>.thumbnail>svg{fill:#EB5757;width:75%;height:75%}:host>#kz-file-block>div>ul>li.state-error>.info>.fileinfo,:host>#kz-file-block>div>ul>li.state-noexist>.info>.fileinfo{color:#EB5757}:host>#kz-file-block>div>ul>li.state-error>.info>.fileinfo svg,:host>#kz-file-block>div>ul>li.state-noexist>.info>.fileinfo svg{fill:#EB5757}:host>#kz-file-block>div>ul>li.state-error>.info>.control>.noexist,:host>#kz-file-block>div>ul>li.state-noexist>.info>.control>.noexist{color:#a3b8df;font-weight:bold}:host>#kz-file-block>div>ul>li.state-error>.message,:host>#kz-file-block>div>ul>li.state-noexist>.message{background-color:rgba(235, 87, 87, 0.1)}:host>#kz-file-block>div>ul>li.state-error>.message>div,:host>#kz-file-block>div>ul>li.state-noexist>.message>div{border-left:3px solid #EB5757;color:#EB5757}:host>#kz-file-block>div>ul>li.state-error>.message>div>div>svg,:host>#kz-file-block>div>ul>li.state-noexist>.message>div>div>svg{fill:#EB5757}:host>#kz-file-block>div>ul>li.state-noexist>.thumbnail{outline-color:#a3b8df}:host>#kz-file-block>div>ul>li.state-noexist>.thumbnail svg{fill:#a3b8df}:host>#kz-file-block>div>ul>li.state-noexist>.info>.fileinfo{color:#a3b8df}:host>#kz-file-block>div>ul>li.state-noexist>.info>.fileinfo svg{fill:#a3b8df}:host>#kz-file-block>div>ul li.init-error{display:block;font-size:14px;color:#EB5757}:host>#kz-file-block>div>ul li.init-error svg{width:25px;height:20px;fill:#EB5757;vertical-align:middle}:host>#kz-file-block>div>ul li.init-error span{vertical-align:middle}:host>#kz-file-block>div>ul li.afile-hide{height:0 !important;padding-top:0 !important;padding-bottom:0 !important;margin-top:0 !important;margin-bottom:0 !important;visibility:hidden !important;opacity:0}:host>#kz-file-block>div>.button{display:inline-block}:host>#kz-file-block>div>.button button:disabled{pointer-events:none}:host>#kz-file-block>div>.button span.caution svg{width:20px;height:20px;vertical-align:middle;fill:orangered;cursor:pointer;transition:all 0.1s 0s ease}:host>#kz-file-block>div>.button span.caution svg:hover{filter:brightness(1.6)}:host>#kz-file-block>div>.button input{display:none}:host>#kz-file-block>div.theme-simple{display:flex;flex-direction:row-reverse;justify-content:flex-end;gap:0 20px}:host>#kz-file-block>div.theme-simple>ul>li{display:block;padding:1px 0 10px 0;margin-bottom:0;border-bottom:none}:host>#kz-file-block>div.theme-simple>ul>li>.info{display:flex;gap:0 10px}:host>#kz-file-block>div.theme-simple>ul>li>.info>.fileinfo .filename svg{width:20px;height:20px;vertical-align:middle}:host>#kz-file-block>div.theme-simple>ul>li>.info>.fileinfo .filename span{vertical-align:middle}:host>#kz-file-block>div.theme-simple>ul>li.state-cued>.loading-bar,:host>#kz-file-block>div.theme-simple>ul>li.state-uploading>.loading-bar{display:block;border:1px solid #a3a3a3;border-radius:3px;height:5px;margin-top:3px;transition:all 0.1s 0s ease}:host>#kz-file-block>div.theme-simple>ul>li.state-cued>.loading-bar-hide,:host>#kz-file-block>div.theme-simple>ul>li.state-uploading>.loading-bar-hide{height:0px;border:0px;margin-top:0px}:host>#kz-file-block>div.view>ul>li:last-child{border-bottom:none;padding-bottom:2px;margin-bottom:0}:host>#kz-file-block .button{word-break:keep-all}:host>#kz-file-block .button>button{cursor:pointer}:host>#kz-file-block #modal{visibility:hidden;position:fixed;z-index:9999;top:0;left:0;opacity:0;transition:all 0.15s 0s ease}:host>#kz-file-block #modal .modal-bg{width:100vw;height:100vh;display:flex;align-items:center;justify-content:center;background:rgba(0, 0, 0, 0.7)}:host>#kz-file-block #modal .modal-bg .modal-content{max-width:80%;max-height:80%}:host>#kz-file-block #modal .modal-bg .modal-content button.close{position:absolute;right:40px;top:30px;border:none;background:none;cursor:pointer}:host>#kz-file-block #modal .modal-bg .modal-content button.close svg{width:40px;fill:#eee;height:40px}:host>#kz-file-block #modal .modal-bg .modal-content button.close:hover svg{fill:#fff}:host>#kz-file-block #modal .modal-bg .modal-content #item{transition:transform 0.15s 0s ease;transform:scale(1.05) rotate(0deg);display:flex}:host>#kz-file-block #modal .modal-bg .modal-content #item img,:host>#kz-file-block #modal .modal-bg .modal-content #item video,:host>#kz-file-block #modal .modal-bg .modal-content #item audio{max-width:80vw;max-height:80vh;box-shadow:5px 5px 30px 0 rgba(0, 0, 0, 0.3)}:host>#kz-file-block #modal .modal-bg .modal-content #item audio{box-shadow:none}:host>#kz-file-block #modal .modal-bg .modal-content #item #download{position:absolute;bottom:-35px;white-space:pre}:host>#kz-file-block #modal .modal-bg .modal-content #item #download a{display:inline-flex;color:#ddd;font-size:12px;align-content:center;align-items:center;gap:0 6px}:host>#kz-file-block #modal .modal-bg .modal-content #item #download a svg{width:20px;height:20px;fill:#ddd}:host>#kz-file-block #modal .modal-bg .modal-content #item #download a:hover{color:#fff}:host>#kz-file-block #modal .modal-bg .modal-content #item #download a:hover svg{fill:#fff}:host>#kz-file-block #modal.modal-show{visibility:visible;opacity:1;backdrop-filter:blur(3px) grayscale(30%)}:host>#kz-file-block #modal.modal-show .modal-content #item{transition:transform 0.15s 0s ease-out;transform:scale(1) rotate(0deg)}:host>#kz-file-block #modal .error{color:#ddd;font-style:italic;letter-spacing:0.5px;font-weight:normal}:host>#kz-file-block .checker-bg,:host>#kz-file-block .checker-bg-mini{background:linear-gradient(45deg, #ccc 25%, transparent 25%, transparent 75%, #ccc 75%), linear-gradient(45deg, #ccc 25%, transparent 25%, transparent 75%, #ccc 75%);background-color:#fff;background-size:20px 20px;background-position:0 0, 10px 10px}:host>#kz-file-block .checker-bg-mini{background-size:10px 10px;background-position:0 0, 5px 5px}:host>#kz-file-block .white-bg{background:#fff}:host>#kz-file-block .drag-over::before{display:block;content:"";width:100%;height:100%;position:absolute;top:0;left:0;background:rgba(255, 255, 0, 0.2);outline:solid 15px rgba(255, 255, 0, 0.2);border-radius:10px}:host>#kz-file-block #debug textarea{display:block;width:100%;height:auto;margin-top:10px;padding:5px;background:#333;color:#eee;font-size:12px;border-radius:3px;overflow-y:auto;line-height:1.2;word-break:break-all}:host>#kz-file-block #debug ul{list-style:none;margin:0;margin-top:1px;padding:0;display:flex;flex-wrap:wrap;gap:1px}:host>#kz-file-block #debug ul li{background-color:#555;color:#eee;font-size:10px;padding:2px 4px;border-radius:4px;margin-bottom:0}:host>#kz-file-block #debug ul li span{font-size:13px;color:#7aff00;font-weight:bold}:host>#kz-file-block #debug small{font-style:italic;color:#555}</style>`;

    		init(
    			this,
    			{
    				target: this.shadowRoot,
    				props: attribute_to_object(this.attributes),
    				customElement: true
    			},
    			instance,
    			create_fragment,
    			safe_not_equal,
    			{
    				theme: 1,
    				files: 0,
    				name: 35,
    				fixfilenamebase: 36,
    				ap: 2,
    				view: 3,
    				debug: 4,
    				width: 5,
    				height: 6,
    				accept: 7,
    				addclass: 8,
    				multiple: 9,
    				editable: 10,
    				parallels: 37,
    				cssfile: 11,
    				maxsize: 38,
    				maxtotal: 39,
    				minsize: 40,
    				onselect: 41,
    				onerror: 42,
    				beforeupload: 43,
    				afterupload: 44,
    				beforecancel: 45,
    				aftercancel: 46,
    				onchange: 47,
    				reload: 48
    			},
    			null,
    			[-1, -1, -1]
    		);

    		if (options) {
    			if (options.target) {
    				insert(options.target, this, options.anchor);
    			}

    			if (options.props) {
    				this.$set(options.props);
    				flush();
    			}
    		}
    	}

    	static get observedAttributes() {
    		return [
    			"theme",
    			"files",
    			"name",
    			"fixfilenamebase",
    			"ap",
    			"view",
    			"debug",
    			"width",
    			"height",
    			"accept",
    			"addclass",
    			"multiple",
    			"editable",
    			"parallels",
    			"cssfile",
    			"maxsize",
    			"maxtotal",
    			"minsize",
    			"onselect",
    			"onerror",
    			"beforeupload",
    			"afterupload",
    			"beforecancel",
    			"aftercancel",
    			"onchange",
    			"reload"
    		];
    	}

    	get theme() {
    		return this.$$.ctx[1];
    	}

    	set theme(theme) {
    		this.$$set({ theme });
    		flush();
    	}

    	get files() {
    		return this.$$.ctx[0];
    	}

    	set files(files) {
    		this.$$set({ files });
    		flush();
    	}

    	get name() {
    		return this.$$.ctx[35];
    	}

    	set name(name) {
    		this.$$set({ name });
    		flush();
    	}

    	get fixfilenamebase() {
    		return this.$$.ctx[36];
    	}

    	set fixfilenamebase(fixfilenamebase) {
    		this.$$set({ fixfilenamebase });
    		flush();
    	}

    	get ap() {
    		return this.$$.ctx[2];
    	}

    	set ap(ap) {
    		this.$$set({ ap });
    		flush();
    	}

    	get view() {
    		return this.$$.ctx[3];
    	}

    	set view(view) {
    		this.$$set({ view });
    		flush();
    	}

    	get debug() {
    		return this.$$.ctx[4];
    	}

    	set debug(debug) {
    		this.$$set({ debug });
    		flush();
    	}

    	get width() {
    		return this.$$.ctx[5];
    	}

    	set width(width) {
    		this.$$set({ width });
    		flush();
    	}

    	get height() {
    		return this.$$.ctx[6];
    	}

    	set height(height) {
    		this.$$set({ height });
    		flush();
    	}

    	get accept() {
    		return this.$$.ctx[7];
    	}

    	set accept(accept) {
    		this.$$set({ accept });
    		flush();
    	}

    	get addclass() {
    		return this.$$.ctx[8];
    	}

    	set addclass(addclass) {
    		this.$$set({ addclass });
    		flush();
    	}

    	get multiple() {
    		return this.$$.ctx[9];
    	}

    	set multiple(multiple) {
    		this.$$set({ multiple });
    		flush();
    	}

    	get editable() {
    		return this.$$.ctx[10];
    	}

    	set editable(editable) {
    		this.$$set({ editable });
    		flush();
    	}

    	get parallels() {
    		return this.$$.ctx[37];
    	}

    	set parallels(parallels) {
    		this.$$set({ parallels });
    		flush();
    	}

    	get cssfile() {
    		return this.$$.ctx[11];
    	}

    	set cssfile(cssfile) {
    		this.$$set({ cssfile });
    		flush();
    	}

    	get maxsize() {
    		return this.$$.ctx[38];
    	}

    	set maxsize(maxsize) {
    		this.$$set({ maxsize });
    		flush();
    	}

    	get maxtotal() {
    		return this.$$.ctx[39];
    	}

    	set maxtotal(maxtotal) {
    		this.$$set({ maxtotal });
    		flush();
    	}

    	get minsize() {
    		return this.$$.ctx[40];
    	}

    	set minsize(minsize) {
    		this.$$set({ minsize });
    		flush();
    	}

    	get onselect() {
    		return this.$$.ctx[41];
    	}

    	set onselect(onselect) {
    		this.$$set({ onselect });
    		flush();
    	}

    	get onerror() {
    		return this.$$.ctx[42];
    	}

    	set onerror(onerror) {
    		this.$$set({ onerror });
    		flush();
    	}

    	get beforeupload() {
    		return this.$$.ctx[43];
    	}

    	set beforeupload(beforeupload) {
    		this.$$set({ beforeupload });
    		flush();
    	}

    	get afterupload() {
    		return this.$$.ctx[44];
    	}

    	set afterupload(afterupload) {
    		this.$$set({ afterupload });
    		flush();
    	}

    	get beforecancel() {
    		return this.$$.ctx[45];
    	}

    	set beforecancel(beforecancel) {
    		this.$$set({ beforecancel });
    		flush();
    	}

    	get aftercancel() {
    		return this.$$.ctx[46];
    	}

    	set aftercancel(aftercancel) {
    		this.$$set({ aftercancel });
    		flush();
    	}

    	get onchange() {
    		return this.$$.ctx[47];
    	}

    	set onchange(onchange) {
    		this.$$set({ onchange });
    		flush();
    	}

    	get reload() {
    		return this.$$.ctx[48];
    	}
    }

    customElements.define("kz-file", Kz_file);

}));
//# sourceMappingURL=mod.js.map
