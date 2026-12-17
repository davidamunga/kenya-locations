(function () {
  "use strict";

  function restRoot(root) {
    if (window.kenyaLocations && window.kenyaLocations.root) {
      return String(window.kenyaLocations.root).replace(/\/$/, "");
    }
    return (root.getAttribute("data-rest") || "").replace(/\/$/, "");
  }

  function fetchJson(root, path) {
    return fetch(restRoot(root) + path, {
      headers: { Accept: "application/json" },
    }).then(function (response) {
      return response.json();
    });
  }

  function itemValue(item) {
    return item.code || item.name || "";
  }

  function fill(select, items, selected) {
    if (!select) {
      return;
    }
    var placeholder = select.getAttribute("data-placeholder") || "Select";
    select.innerHTML = "";
    var empty = document.createElement("option");
    empty.value = "";
    empty.textContent = placeholder;
    select.appendChild(empty);
    (items || []).forEach(function (item) {
      var option = document.createElement("option");
      option.value = itemValue(item);
      option.textContent = item.name;
      if (selected && selected === option.value) {
        option.selected = true;
      }
      select.appendChild(option);
    });
    select.disabled = !items || items.length === 0;
  }

  function selectedLabel(select) {
    if (!select || !select.value || select.selectedIndex < 0) {
      return "";
    }
    var option = select.options[select.selectedIndex];
    return option ? String(option.textContent || "").trim() : "";
  }

  function updatePath(root) {
    var path = root.querySelector("[data-kenya-path]");
    if (!path) {
      return;
    }
    var parts = ["county", "locality", "area"]
      .map(function (field) {
        return selectedLabel(root.querySelector("[data-kenya-field=" + field + "]"));
      })
      .filter(Boolean);
    path.textContent = parts.length
      ? parts.join(" · ")
      : path.getAttribute("data-empty") || "";
  }

  function consumeSelected(select) {
    if (!select) {
      return "";
    }
    var value = select.getAttribute("data-selected") || select.value || "";
    select.removeAttribute("data-selected");
    return value;
  }

  function countyFromLabel(label) {
    var name = String(label || "").trim();
    name = name.replace(/^.*[—–-]\s+/, "");
    name = name.replace(/\s+County$/i, "");
    return name.trim();
  }

  function countyKey(root) {
    var county = root.querySelector("[data-kenya-field=county]");
    if (county && county.value) {
      return county.value;
    }
    var selector = root.getAttribute("data-kenya-county-from");
    if (!selector) {
      return "";
    }
    var external = document.querySelector(selector);
    if (!external || !external.value) {
      return "";
    }
    if (external.options && external.selectedIndex >= 0) {
      var selected = external.options[external.selectedIndex];
      var fromLabel = countyFromLabel(selected ? selected.textContent : "");
      if (fromLabel) {
        return fromLabel;
      }
    }
    return countyFromLabel(external.value);
  }

  function isKenyaValue(value) {
    return value === "KE" || String(value).indexOf("KE:") === 0;
  }

  function countryStateField(countrySelector) {
    if (!countrySelector) {
      return null;
    }
    return document.querySelector(
      countrySelector.replace(/_country$/, "_state_field"),
    );
  }

  function syncCountyToWooState(root) {
    var county = root.querySelector("[data-kenya-field=county]");
    var selector = root.getAttribute("data-kenya-sync-state");
    if (!county || !selector) {
      return;
    }
    var state = document.querySelector(selector);
    if (!state || !state.options) {
      return;
    }
    var selected = county.selectedIndex >= 0 ? county.options[county.selectedIndex] : null;
    var name = countyFromLabel(selected ? selected.textContent : "");
    if (!name) {
      return;
    }
    for (var i = 0; i < state.options.length; i++) {
      if (countyFromLabel(state.options[i].textContent) === name) {
        if (state.value !== state.options[i].value) {
          state.value = state.options[i].value;
          state.dispatchEvent(new Event("change", { bubbles: true }));
        }
        return;
      }
    }
  }

  function syncCountry(root) {
    var selector = root.getAttribute("data-kenya-country-from");
    if (!selector) {
      return;
    }
    var country = document.querySelector(selector);
    if (!country) {
      return;
    }
    var value = String(country.value || "");
    var hide = value !== "" && !isKenyaValue(value);
    var stateField = countryStateField(selector);

    if (stateField && value !== "") {
      stateField.hidden = isKenyaValue(value);
    }

    if (root.matches("table")) {
      root.querySelectorAll(".kenya-locations-store-setting").forEach(function (row) {
        row.hidden = hide;
      });
      return;
    }
    root.hidden = hide;
  }

  // `keep` is the Area to restore when the caller emptied the list while reloading Locations.
  function loadAreas(root, keep) {
    var locality = root.querySelector("[data-kenya-field=locality]");
    var area = root.querySelector("[data-kenya-field=area]");
    var key = locality ? locality.value : "";
    if (!key) {
      fill(area, [], "");
      updatePath(root);
      return;
    }
    var selected = consumeSelected(area) || keep || "";
    var requested = area ? area.value : "";
    var county = countyKey(root);
    var path = "/localities/" + encodeURIComponent(key) + "/areas";
    if (county) {
      path += "?county=" + encodeURIComponent(county);
    }
    fetchJson(root, path).then(function (items) {
      // Keep a choice made while the request was in flight over the one saved on the page.
      fill(area, items, area && area.value !== requested ? area.value : selected);
      updatePath(root);
      priceRestoredPlace(root);
    });
  }

  function loadLocalities(root) {
    var locality = root.querySelector("[data-kenya-field=locality]");
    var area = root.querySelector("[data-kenya-field=area]");
    var key = countyKey(root);
    // WooCommerce triggers setup more than once on a page with a saved address. Remember the
    // Location and Area before the lists are emptied, so a reload that changes nothing keeps them.
    var keptLocality = locality ? locality.getAttribute("data-selected") || locality.value : "";
    var keptArea = area ? area.getAttribute("data-selected") || area.value : "";
    fill(area, [], "");
    if (!key) {
      fill(locality, [], "");
      updatePath(root);
      return;
    }
    var selected = consumeSelected(locality);
    var requested = locality ? locality.value : "";
    fetchJson(
      root,
      "/counties/" + encodeURIComponent(key) + "/localities",
    ).then(function (items) {
      // Keep a choice made while the request was in flight over the one saved on the page.
      fill(locality, items, locality && locality.value !== requested ? locality.value : selected);
      updatePath(root);
      if (locality && locality.value) {
        loadAreas(root, locality.value === keptLocality ? keptArea : "");
      }
    });
  }

  function refresh(root) {
    syncCountry(root);
    if (countyKey(root)) {
      loadLocalities(root);
    }
    syncCountyToWooState(root);
    updatePath(root);
  }

  function promoteStoreAddressTable() {
    var locality = document.getElementById("woocommerce_store_locality");
    if (!locality) {
      return;
    }
    var table = locality.closest("table");
    if (!table) {
      return;
    }
    table.setAttribute("data-kenya-locations", "1");
    table.setAttribute("data-kenya-county-from", "#woocommerce_default_country");
    table.setAttribute("data-kenya-country-from", "#woocommerce_default_country");
  }

  var refreshTimer = null;

  // A saved address is restored after the checkout first prices shipping, so price it once more
  // when the restored place is in. Later changes already refresh through the change handlers.
  function priceRestoredPlace(root) {
    var locality = root.querySelector("[data-kenya-field=locality]");
    if (root.getAttribute("data-kenya-priced") || !locality || !locality.value) {
      return;
    }
    root.setAttribute("data-kenya-priced", "1");
    requestCheckoutRefresh(root);
  }

  // Classic checkout prices shipping from the posted form, so ask WooCommerce to
  // recalculate when the place changes. Debounced: county, location and area can
  // change in quick succession.
  function requestCheckoutRefresh(root) {
    if (!root || !root.hasAttribute("data-kenya-sync-state")) {
      return;
    }
    var $ = window.jQuery;
    if (!$ || !document.querySelector("form.checkout")) {
      return;
    }
    clearTimeout(refreshTimer);
    refreshTimer = setTimeout(function () {
      $(document.body).trigger("update_checkout");
    }, 250);
  }

  // My Account saves and validates the Checkout block's two fields itself (Location and Area, each
  // listing every county). Post the choice under the names and values it expects
  // (`_wc_billing/kenya-locations/locality` = `KE30|Karen`, `.../area` = `KE30|Karen|Hardy`), so a
  // saved address keeps its Location and Area. The prefix is set only where that applies.
  function mirrorWooFields(root) {
    var prefix = root && root.getAttribute("data-kenya-wc-prefix");
    if (!prefix) {
      return;
    }
    root.querySelectorAll("input[data-kenya-wc]").forEach(function (input) {
      input.remove();
    });

    var stateSelector = root.getAttribute("data-kenya-sync-state");
    var state = stateSelector ? document.querySelector(stateSelector) : null;
    var county = root.querySelector("[data-kenya-field=county]");
    var locality = root.querySelector("[data-kenya-field=locality]");
    var area = root.querySelector("[data-kenya-field=area]");
    if (!state || !state.value || !county || !county.value || !locality || !locality.value) {
      return;
    }

    function add(kind, value) {
      var input = document.createElement("input");
      input.type = "hidden";
      input.setAttribute("data-kenya-wc", "1");
      input.name = prefix + "kenya-locations/" + kind;
      input.value = value;
      root.appendChild(input);
    }

    add("locality", state.value + "|" + locality.value);
    if (area && area.value) {
      add("area", state.value + "|" + locality.value + "|" + area.value);
    }
  }

  function boot() {
    promoteStoreAddressTable();
    document.querySelectorAll("[data-kenya-locations]").forEach(function (root) {
      refresh(root);
      mirrorWooFields(root);
    });
  }

  document.addEventListener("change", function (event) {
    var target = event.target;
    if (!target || !target.closest) {
      return;
    }

    var root = target.closest("[data-kenya-locations]");
    if (root && target.matches("[data-kenya-field=county]")) {
      loadLocalities(root);
      syncCountyToWooState(root);
      updatePath(root);
      mirrorWooFields(root);
      requestCheckoutRefresh(root);
      return;
    }
    if (root && target.matches("[data-kenya-field=locality]")) {
      loadAreas(root);
      updatePath(root);
      mirrorWooFields(root);
      requestCheckoutRefresh(root);
      return;
    }
    if (root && target.matches("[data-kenya-field=area]")) {
      updatePath(root);
      mirrorWooFields(root);
      requestCheckoutRefresh(root);
      return;
    }

    document
      .querySelectorAll("[data-kenya-locations][data-kenya-county-from]")
      .forEach(function (el) {
        var selector = el.getAttribute("data-kenya-county-from");
        if (selector && target.matches(selector)) {
          loadLocalities(el);
        }
      });

    document
      .querySelectorAll("[data-kenya-locations][data-kenya-country-from]")
      .forEach(function (el) {
        var selector = el.getAttribute("data-kenya-country-from");
        if (selector && target.matches(selector)) {
          syncCountry(el);
        }
      });
  });

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }

  document.body.addEventListener("updated_checkout", boot);
  document.body.addEventListener("country_to_state_changed", boot);
})();
