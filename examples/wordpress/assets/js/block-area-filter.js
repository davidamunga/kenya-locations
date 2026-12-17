/**
 * Checkout block: show only the Areas of the chosen Location.
 *
 * WooCommerce registers select options statically, so the Area field lists every area in
 * the county (value "Locality|Area"). This hides the ones that belong to other Locations
 * and clears an Area that stops matching. The server still drops mismatched pairs.
 */
(function () {
  "use strict";

  var LOCALITY = "kenya-locations-locality-";
  var AREA = "kenya-locations-area-";

  function areaSelectFor(locality) {
    var id = locality.id.replace(LOCALITY, AREA);
    return id === locality.id ? null : document.getElementById(id);
  }

  // React owns the select's value, so set it through the native setter and fire the event it listens to.
  function clearSelect(select) {
    var setter = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, "value").set;
    setter.call(select, "");
    select.dispatchEvent(new Event("change", { bubbles: true }));
  }

  function filter(locality, area) {
    var chosen = locality.value;
    var selectedHidden = false;

    Array.prototype.forEach.call(area.options, function (option) {
      var show = option.value === "" || chosen === "" || option.value.split("|")[0] === chosen;
      option.hidden = !show;
      option.disabled = !show;
      if (!show && option.selected && option.value !== "") {
        selectedHidden = true;
      }
    });

    if (selectedHidden) {
      clearSelect(area);
    }
  }

  var queued = false;

  function apply() {
    queued = false;
    var localities = document.querySelectorAll('select[id*="' + LOCALITY + '"]');
    Array.prototype.forEach.call(localities, function (locality) {
      var area = areaSelectFor(locality);
      if (area) {
        filter(locality, area);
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
    if (target && target.id && target.id.indexOf(LOCALITY) !== -1) {
      schedule();
    }
  });

  // The block renders and re-renders its fields after load (county changes, address updates).
  new MutationObserver(schedule).observe(document.body, { childList: true, subtree: true });
  schedule();
})();
