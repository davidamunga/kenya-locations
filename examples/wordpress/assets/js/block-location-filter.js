/**
 * Checkout block: narrow the Location and Area lists to the chosen County.
 *
 * WooCommerce registers select options statically, so the two fields list every Location and
 * every Area in Kenya. Each value starts with the State code (`KE30|Karen`, `KE30|Karen|Hardy`),
 * which lets this show only the options that belong to the chosen State, and only the Areas of the
 * chosen Location. It clears a choice that stops matching. The server drops a mismatched pair too.
 */
(function () {
  "use strict";

  var LOCALITY = "kenya-locations-locality";
  var AREA = "kenya-locations-area";

  // React owns the select's value, so set it through the native setter and fire the event it listens to.
  function clearSelect(select) {
    var setter = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, "value").set;
    setter.call(select, "");
    select.dispatchEvent(new Event("change", { bubbles: true }));
    dropOurValidationErrors();
  }

  // Clearing a required field makes the block flag it, and the block holds back address updates
  // while a field has an error, so the next County change would not reach the server. Drop that
  // error: nothing is wrong, the shopper just has not chosen a Location for the new County yet.
  // The block still checks required fields when the order is placed.
  function dropOurValidationErrors() {
    var data = window.wp && window.wp.data;
    if (!data) {
      return;
    }
    setTimeout(function () {
      var validation = data.dispatch("wc/store/validation");
      var ids = [];
      ["shipping", "billing"].forEach(function (group) {
        ["locality", "area"].forEach(function (kind) {
          ids.push(group + "_kenya-locations/" + kind, group + "-kenya-locations-" + kind);
        });
      });
      // Newer WooCommerce can list the errors; older cannot, so the ids above cover both.
      var list = data.select("wc/store/validation").getValidationErrors;
      if (list) {
        Object.keys(list() || {}).forEach(function (id) {
          if (id.indexOf("kenya-locations") !== -1) {
            ids.push(id);
          }
        });
      }
      ids.forEach(function (id) {
        validation.clearValidationError(id);
      });
    }, 0);
  }

  // The Location is required, and the block holds back address updates while a required field is
  // empty. Clearing it the moment the County changes would stop the new County (and its delivery
  // price) from reaching the server. The server ignores a Location of another County meanwhile, so
  // wait until the block has sent the change, then clear.
  var clearing = [];

  function clearWhenSent(select) {
    if (clearing.indexOf(select) !== -1) {
      return;
    }
    clearing.push(select);

    var cart = window.wp && window.wp.data && window.wp.data.select("wc/store/cart");
    var sawBusy = false;
    var waited = 0;
    var timer = setInterval(function () {
      waited += 300;
      var busy = !!(cart && cart.isCustomerDataUpdating && cart.isCustomerDataUpdating());
      var sent = sawBusy && !busy;
      sawBusy = sawBusy || busy;
      // The update is debounced by 2 to 6 seconds; give up waiting after 15 and clear anyway.
      if (sent || waited >= 15000 || !document.body.contains(select)) {
        clearInterval(timer);
        clearing.splice(clearing.indexOf(select), 1);
        if (document.body.contains(select) && select.options[select.selectedIndex] && select.options[select.selectedIndex].hidden) {
          clearSelect(select);
        }
      }
    }, 300);
  }

  function narrow(select, prefix, deferClear) {
    var selectedHidden = false;
    var visible = 0;

    Array.prototype.forEach.call(select.options, function (option) {
      var show = option.value === "" || option.value.indexOf(prefix) === 0;
      if (option.hidden === show) {
        option.hidden = !show;
        option.disabled = !show;
      }
      if (show && option.value !== "") {
        visible++;
      }
      if (!show && option.selected && option.value !== "") {
        selectedHidden = true;
      }
    });

    if (selectedHidden) {
      if (deferClear) {
        clearWhenSent(select);
      } else {
        clearSelect(select);
      }
    }
    return visible;
  }

  var queued = false;

  function apply() {
    queued = false;
    var localities = document.querySelectorAll('select[id$="-' + LOCALITY + '"]');
    Array.prototype.forEach.call(localities, function (locality) {
      var group = locality.id.slice(0, locality.id.length - LOCALITY.length - 1);
      var state = document.getElementById(group + "-state");
      var area = document.getElementById(group + "-" + AREA);
      var stateCode = state && state.value ? state.value : "";

      // No county chosen yet: offer none until there is one.
      narrow(locality, stateCode === "" ? "\u0000" : stateCode + "|", true);
      if (area) {
        var chosen = locality.value;
        narrow(area, chosen === "" ? "\u0000" : chosen + "|");
      }
    });
  }

  function schedule() {
    if (!queued) {
      queued = true;
      window.requestAnimationFrame(apply);
    }
  }

  document.addEventListener("change", function (event) {
    var target = event.target;
    if (target && target.id && /-(state|kenya-locations-locality)$/.test(target.id)) {
      schedule();
    }
  });

  // The block renders and re-renders its fields after load (county changes, address updates).
  new MutationObserver(schedule).observe(document.body, { childList: true, subtree: true });
  schedule();
})();
