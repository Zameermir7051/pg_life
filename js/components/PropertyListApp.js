(function () {
  const { useState, useEffect, useCallback, createElement: h } = React;

  function optimizeImg(url) {
    if (!url) return "";
    return url.replace("w=900&q=80", "w=520&q=70");
  }

  function PropertyCard({ property, onToggleInterest, togglingId }) {
    const isToggling = togglingId === property.id;
    return h(
      "div",
      { className: "col-md-6 col-lg-4" },
      h(
        "div",
        { className: "card property-card h-100 border-0 shadow-sm overflow-hidden" },
        h(
          "div",
          { className: "position-relative" },
          h("img", {
            src: optimizeImg(property.image_url),
            className: "card-img-top property-img",
            alt: property.name,
            loading: "lazy",
            decoding: "async"
          }),
          h(
            "span",
            {
              className: `badge gender-badge gender-${property.gender} position-absolute top-0 start-0 m-3 text-capitalize`
            },
            property.gender
          ),
          h(
            "button",
            {
              type: "button",
              className: "interest-pill-btn position-absolute top-0 end-0 m-3",
              title: property.is_interested ? "Remove from shortlist" : "Mark as interested",
              onClick: () => onToggleInterest(property.id),
              disabled: isToggling
            },
            isToggling
              ? h("span", { className: "spinner-border spinner-border-sm text-danger", role: "status" })
              : h("i", {
                  className: `bi ${property.is_interested ? "bi-heart-fill text-danger" : "bi-heart text-dark"} fs-5`
                })
          ),
          h(
            "span",
            { className: "badge bg-dark bg-opacity-75 position-absolute bottom-0 start-0 m-3" },
            h("i", { className: "bi bi-star-fill text-warning me-1" }),
            Number(property.rating).toFixed(1)
          )
        ),
        h(
          "div",
          { className: "card-body d-flex flex-column" },
          h(
            "div",
            { className: "d-flex justify-content-between align-items-center mb-1" },
            h(
              "span",
              { className: "small text-primary fw-semibold" },
              h("i", { className: "bi bi-geo-alt me-1" }),
              property.city
            ),
            h(
              "span",
              { className: "small text-muted" },
              h("i", { className: "bi bi-heart-fill text-danger me-1" }),
              `${property.interested_count} interested`
            )
          ),
          h("h5", { className: "card-title fw-bold mb-1" }, property.name),
          h("p", { className: "text-muted small mb-3" }, property.address),
          h(
            "div",
            { className: "d-flex flex-wrap gap-1 mb-3 flex-grow-1 align-content-start" },
            (property.amenities || []).slice(0, 4).map((am, idx) =>
              h(
                "span",
                { key: idx, className: "badge bg-light text-secondary border fw-normal" },
                h("i", { className: `bi ${am.icon} me-1 text-primary` }),
                am.name
              )
            )
          ),
          h(
            "div",
            { className: "d-flex justify-content-between align-items-center pt-3 border-top" },
            h(
              "div",
              null,
              h("span", { className: "fs-5 fw-bold text-dark" }, `₹${Number(property.price).toLocaleString("en-IN")}`),
              h("span", { className: "text-muted small" }, " / month")
            ),
            h(
              "a",
              { href: `property_detail.php?id=${property.id}`, className: "btn btn-primary btn-sm px-3" },
              "View Details"
            )
          )
        )
      )
    );
  }

  function PropertyListApp({ initialCity, initialGender }) {
    const [city, setCity] = useState(initialCity || "");
    const [gender, setGender] = useState(initialGender || "");
    const [maxPrice, setMaxPrice] = useState("20000");
    const [search, setSearch] = useState("");
    const [sort, setSort] = useState("rating_desc");
    const [cities, setCities] = useState(["Delhi", "Mumbai", "Bengaluru", "Hyderabad", "Pune"]);
    const [properties, setProperties] = useState([]);
    const [loading, setLoading] = useState(true);
    const [togglingId, setTogglingId] = useState(null);
    const [error, setError] = useState("");

    const fetchProperties = useCallback(async () => {
      setLoading(true);
      setError("");
      try {
        const params = new URLSearchParams();
        if (city) params.set("city", city);
        if (gender) params.set("gender", gender);
        if (maxPrice) params.set("max_price", maxPrice);
        if (search.trim()) params.set("search", search.trim());
        if (sort) params.set("sort", sort);

        const res = await fetch(`api/get_properties.php?${params.toString()}`, {
          headers: { "X-Requested-With": "XMLHttpRequest" }
        });
        const data = await res.json();
        if (!data.success) throw new Error(data.message || "Failed to load");

        setProperties(data.properties || []);
        if (data.cities && data.cities.length) setCities(data.cities);
      } catch (err) {
        setError(err.message || "Unable to fetch properties.");
      } finally {
        setLoading(false);
      }
    }, [city, gender, maxPrice, search, sort]);

    useEffect(() => {
      const timer = setTimeout(fetchProperties, 150);
      return () => clearTimeout(timer);
    }, [fetchProperties]);

    const handleToggleInterest = async (propertyId) => {
      setTogglingId(propertyId);
      try {
        const res = await fetch("api/toggle_interest.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "XMLHttpRequest"
          },
          body: new URLSearchParams({ property_id: propertyId })
        });
        const data = await res.json();
        if (data.auth_required) {
          window.PGLife.showToast(data.message, "warning");
          window.PGLife.openLoginModal();
          return;
        }
        if (data.success) {
          setProperties((prev) =>
            prev.map((p) =>
              p.id === propertyId
                ? { ...p, is_interested: data.is_interested, interested_count: data.interested_count }
                : p
            )
          );
          window.PGLife.updateNavbarShortlistCount(data.shortlist_total);
          window.PGLife.showToast(data.message, data.is_interested ? "success" : "secondary");
        }
      } catch {
        window.PGLife.showToast("Network error while updating shortlist.", "danger");
      } finally {
        setTogglingId(null);
      }
    };

    const resetFilters = () => {
      setCity("");
      setGender("");
      setMaxPrice("20000");
      setSearch("");
      setSort("rating_desc");
    };

    return h(
      "div",
      null,
      h(
        "div",
        { className: "card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4" },
        h(
          "div",
          { className: "row g-3 align-items-end" },
          h(
            "div",
            { className: "col-md-3" },
            h("label", { className: "form-label small fw-semibold" }, "City"),
            h(
              "select",
              { className: "form-select", value: city, onChange: (e) => setCity(e.target.value) },
              h("option", { value: "" }, "All Cities"),
              cities.map((c) => h("option", { key: c, value: c }, c))
            )
          ),
          h(
            "div",
            { className: "col-md-2" },
            h("label", { className: "form-label small fw-semibold" }, "Gender"),
            h(
              "select",
              { className: "form-select", value: gender, onChange: (e) => setGender(e.target.value) },
              h("option", { value: "" }, "Any"),
              h("option", { value: "male" }, "Male"),
              h("option", { value: "female" }, "Female"),
              h("option", { value: "unisex" }, "Unisex")
            )
          ),
          h(
            "div",
            { className: "col-md-3" },
            h(
              "label",
              { className: "form-label small fw-semibold d-flex justify-content-between" },
              h("span", null, "Max Budget"),
              h("span", { className: "text-primary" }, `₹${Number(maxPrice).toLocaleString("en-IN")}/mo`)
            ),
            h("input", {
              type: "range",
              className: "form-range",
              min: "6000",
              max: "20000",
              step: "500",
              value: maxPrice,
              onChange: (e) => setMaxPrice(e.target.value)
            })
          ),
          h(
            "div",
            { className: "col-md-2" },
            h("label", { className: "form-label small fw-semibold" }, "Sort By"),
            h(
              "select",
              { className: "form-select", value: sort, onChange: (e) => setSort(e.target.value) },
              h("option", { value: "rating_desc" }, "Highest Rated"),
              h("option", { value: "price_asc" }, "Price: Low to High"),
              h("option", { value: "price_desc" }, "Price: High to Low")
            )
          ),
          h(
            "div",
            { className: "col-md-2" },
            h("label", { className: "form-label small fw-semibold" }, "Search"),
            h("input", {
              type: "text",
              className: "form-control",
              placeholder: "Locality / PG...",
              value: search,
              onChange: (e) => setSearch(e.target.value)
            })
          )
        )
      ),
      h(
        "div",
        { className: "d-flex justify-content-between align-items-center mb-3" },
        h(
          "div",
          { className: "small text-muted" },
          loading
            ? h("span", null, h("span", { className: "spinner-border spinner-border-sm text-primary me-2" }), "Updating results...")
            : h("span", null, "Showing ", h("strong", null, properties.length), " matching PG properties")
        ),
        (city || gender || maxPrice !== "20000" || search) &&
          h(
            "button",
            { className: "btn btn-link btn-sm text-decoration-none p-0", onClick: resetFilters },
            h("i", { className: "bi bi-arrow-counterclockwise me-1" }),
            "Reset Filters"
          )
      ),
      error && h("div", { className: "alert alert-danger" }, error),
      loading
        ? h(
            "div",
            { className: "row g-4" },
            [1, 2, 3].map((n) => h("div", { key: n, className: "col-md-6 col-lg-4" }, h("div", { className: "skeleton-card" })))
          )
        : properties.length === 0
        ? h(
            "div",
            { className: "text-center py-5 bg-light rounded-4" },
            h("i", { className: "bi bi-search fs-1 text-muted" }),
            h("h5", { className: "fw-bold mt-2" }, "No matching PGs found"),
            h("p", { className: "text-muted small mb-3" }, "Try increasing your budget or clearing active filters."),
            h("button", { className: "btn btn-primary btn-sm", onClick: resetFilters }, "Show All Properties")
          )
        : h(
            "div",
            { className: "row g-4" },
            properties.map((prop) =>
              h(PropertyCard, {
                key: prop.id,
                property: prop,
                onToggleInterest: handleToggleInterest,
                togglingId
              })
            )
          )
    );
  }

  const rootEl = document.getElementById("react-property-list-root");
  if (rootEl) {
    ReactDOM.createRoot(rootEl).render(
      h(PropertyListApp, {
        initialCity: rootEl.dataset.initialCity,
        initialGender: rootEl.dataset.initialGender
      })
    );
  }
})();
